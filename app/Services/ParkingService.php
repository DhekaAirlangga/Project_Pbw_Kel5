<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * MySQL-backed parking queries and reservation lifecycle operations.
 *
 * No schema management is performed here. MySQL remains authoritative for
 * clocks, status, reservation expiry, and transaction row locks.
 */
class ParkingService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function expireReservations(): void
    {
        $this->db->query(
            "UPDATE parking_reservations SET status = 'expired'
             WHERE status = 'reserved' AND expires_at <= NOW()"
        );
    }

    public function locations(bool $activeOnly = true): array
    {
        $builder = $this->db->table('parking_locations')
            ->select('id, name, capacity_car, capacity_motor, active');
        if ($activeOnly) {
            $builder->where('active', 1);
        }

        return $builder->orderBy('name')->get()->getResultArray();
    }

    public function availability(int $locationId): array
    {
        $location = $this->db->query(
            'SELECT capacity_car, capacity_motor FROM parking_locations WHERE id = ? AND active = 1',
            [$locationId]
        )->getRowArray();
        if (! $location) {
            return [];
        }

        $counts = $this->db->query(
            "SELECT vehicle_type, COUNT(*) AS occupied
             FROM parking_reservations
             WHERE location_id = ? AND
               (status = 'parking' OR (status = 'reserved' AND expires_at > NOW()))
             GROUP BY vehicle_type",
            [$locationId]
        )->getResultArray();
        $occupied = ['Mobil' => 0, 'Motor' => 0];
        foreach ($counts as $row) {
            $occupied[$row['vehicle_type']] = (int) $row['occupied'];
        }

        return [
            'Mobil' => $this->slot((int) $location['capacity_car'], $occupied['Mobil']),
            'Motor' => $this->slot((int) $location['capacity_motor'], $occupied['Motor']),
        ];
    }

    public function activeReservation(string $role, string $reference): ?array
    {
        $row = $this->db->query(
            "SELECT r.*, l.name AS location_name
             FROM parking_reservations r
             JOIN parking_locations l ON l.id = r.location_id
             WHERE r.user_type = ? AND r.user_ref = ?
               AND (r.status = 'parking' OR (r.status = 'reserved' AND r.expires_at > NOW()))
             ORDER BY r.id DESC LIMIT 1",
            [$role, $reference]
        )->getRowArray();

        return $row ?: null;
    }

    public function memberHistory(string $role, string $reference): array
    {
        return $this->db->query(
            "SELECT r.plate AS plat, r.vehicle_type AS tipe,
                    COALESCE(r.started_at, r.created_at) AS masuk, r.ended_at AS keluar,
                    r.duration_hours AS durasi, r.cost AS biaya, r.location_id,
                    l.name AS lokasi,
                    CASE r.status WHEN 'parking' THEN 'Parkir'
                         WHEN 'completed' THEN 'Keluar' ELSE 'Reservasi' END AS status
             FROM parking_reservations r
             JOIN parking_locations l ON l.id = r.location_id
             WHERE r.user_type = ? AND r.user_ref = ?
             ORDER BY r.created_at DESC LIMIT 5",
            [$role, $reference]
        )->getResultArray();
    }

    public function reserve(string $role, string $reference, int $locationId): array
    {
        if (! in_array($role, ['civitas', 'mitra'], true) || $reference === '') {
            return ['error' => 'Data kendaraan atau lokasi tidak valid. Periksa profil Anda lalu coba lagi.'];
        }

        $accountTable = $role === 'mitra' ? 'users_mitra' : 'users_civitas';
        $referenceColumn = $role === 'mitra' ? 'id_mitra' : 'npm';
        $this->expireReservations();
        $this->db->transBegin();

        try {
            $account = $this->db->query(
                "SELECT nama, plat, tipe FROM {$accountTable} WHERE {$referenceColumn} = ? FOR UPDATE",
                [$reference]
            )->getRowArray();
            if (! $account || ! $this->validVehicle((string) $account['plat'], (string) $account['tipe'])) {
                return $this->rollbackError('Data kendaraan pada profil tidak valid. Perbarui atau hubungi pengelola akun.');
            }

            $location = $this->db->query(
                'SELECT id, name, capacity_car, capacity_motor FROM parking_locations WHERE id = ? AND active = 1 FOR UPDATE',
                [$locationId]
            )->getRowArray();
            if (! $location) {
                return $this->rollbackError('Lokasi parkir tidak tersedia. Pilih fakultas lain.');
            }

            $active = $this->db->query(
                "SELECT id FROM parking_reservations WHERE user_type = ? AND user_ref = ?
                 AND (status = 'parking' OR (status = 'reserved' AND expires_at > NOW())) LIMIT 1",
                [$role, $reference]
            )->getRowArray();
            if ($active) {
                return $this->rollbackError('Anda masih memiliki reservasi aktif atau kendaraan yang sedang parkir.');
            }

            $plate = $this->normalizePlate((string) $account['plat']);
            if ($this->db->query(
                "SELECT id FROM parking_reservations WHERE plate = ?
                 AND (status = 'parking' OR (status = 'reserved' AND expires_at > NOW())) LIMIT 1",
                [$plate]
            )->getRowArray()) {
                return $this->rollbackError('Nomor polisi ini masih digunakan dalam reservasi aktif.');
            }

            $vehicleType = (string) $account['tipe'];
            $capacity = $vehicleType === 'Mobil'
                ? (int) $location['capacity_car']
                : (int) $location['capacity_motor'];
            $occupied = (int) $this->db->query(
                "SELECT COUNT(*) AS total FROM parking_reservations
                 WHERE location_id = ? AND vehicle_type = ?
                 AND (status = 'parking' OR (status = 'reserved' AND expires_at > NOW()))",
                [$locationId, $vehicleType]
            )->getRow('total');
            if ($occupied >= $capacity) {
                return $this->rollbackError('Slot ' . $vehicleType . ' di ' . $location['name'] . ' sudah penuh.');
            }

            $this->db->query(
                "INSERT INTO parking_reservations
                 (user_type, user_ref, user_name, plate, vehicle_type, location_id, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))",
                [$role, $reference, (string) $account['nama'], $plate, $vehicleType, $locationId]
            );
            $this->db->transCommit();

            return ['success' => 'Slot berhasil direservasi di ' . $location['name']
                . '. Tunjukkan kartu digital kepada petugas dalam 30 menit.'];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function cancelReservation(string $role, string $reference, mixed $reservationId): array
    {
        $id = filter_var($reservationId, FILTER_VALIDATE_INT);
        if ($id === false || $id === null) {
            return ['error' => 'Reservasi yang dipilih tidak valid.'];
        }

        $this->expireReservations();
        $this->db->query(
            "UPDATE parking_reservations SET status = 'cancelled'
             WHERE id = ? AND user_type = ? AND user_ref = ? AND status = 'reserved'",
            [(int) $id, $role, $reference]
        );

        return $this->db->affectedRows() === 1
            ? ['success' => 'Reservasi dibatalkan dan slot tersedia kembali.']
            : ['error' => 'Reservasi tidak ditemukan atau sudah diproses petugas.'];
    }

    public function authenticatedAdmin(int $id): ?array
    {
        return $this->db->query(
            'SELECT a.id, a.nama, a.username, a.role, a.location_id, a.active, l.name AS location_name
             FROM users_admin a LEFT JOIN parking_locations l ON l.id = a.location_id
             WHERE a.id = ? AND a.active = 1 LIMIT 1',
            [$id]
        )->getRowArray() ?: null;
    }

    public function startOrFinish(array $admin, mixed $reservationId, string $operation, array $input): array
    {
        if ($operation === 'start') {
            $plate = $this->normalizePlate(trim((string) ($input['plate'] ?? '')));
            $type = trim((string) ($input['vehicle_type'] ?? ''));
        } else {
            $plate = '';
            $type = '';
        }

        $this->expireReservations();
        $this->db->transBegin();
        try {
            $reservation = $this->db->query(
                'SELECT * FROM parking_reservations WHERE id = ? AND location_id = ? FOR UPDATE',
                [(int) $reservationId, (int) $admin['location_id']]
            )->getRowArray();
            if (! $reservation) {
                return $this->rollbackError('Reservasi tidak ditemukan di lokasi tugas Anda.');
            }

            if ($operation === 'start') {
                if ($reservation['status'] !== 'reserved') {
                    return $this->rollbackError('Reservasi sudah kedaluwarsa atau sudah diproses.');
                }
                if ($plate !== $reservation['plate'] || $type !== $reservation['vehicle_type']) {
                    return $this->rollbackError('Validasi gagal. Cocokkan nomor polisi dan jenis kendaraan dengan reservasi.');
                }
                $this->db->query(
                    "UPDATE parking_reservations SET status = 'parking', started_at = NOW()
                     WHERE id = ? AND status = 'reserved'",
                    [(int) $reservationId]
                );
                $this->db->transCommit();

                return ['success' => 'Kendaraan ' . $reservation['plate'] . ' mulai parkir.'];
            }

            if ($operation !== 'finish' || $reservation['status'] !== 'parking') {
                return $this->rollbackError('Kendaraan ini tidak sedang berstatus parkir.');
            }
            $time = $this->db->query(
                'SELECT NOW() AS ended_at, TIMESTAMPDIFF(SECOND, ?, NOW()) AS elapsed',
                [$reservation['started_at']]
            )->getRowArray();
            $elapsed = max(0, (int) $time['elapsed']);
            $duration = self::durationHours($elapsed);
            $cost = self::parkingCost(
                (string) $reservation['vehicle_type'],
                $duration,
                (string) ($reservation['user_type'] ?? 'mitra'),
            );
            $this->db->query(
                "UPDATE parking_reservations
                 SET status = 'completed', ended_at = ?, duration_hours = ?, cost = ?
                 WHERE id = ? AND status = 'parking'",
                [$time['ended_at'], $duration, $cost, (int) $reservationId]
            );
            $this->db->transCommit();

            return ['success' => 'Kendaraan ' . $reservation['plate'] . ' selesai parkir. Total biaya: '
                . $this->rupiah($cost) . '.'];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function memberByRole(string $role, string $reference): ?array
    {
        $table = $role === 'mitra' ? 'users_mitra' : 'users_civitas';
        $column = $role === 'mitra' ? 'id_mitra' : 'npm';

        return $this->db->table($table)->where($column, $reference)->get()->getRowArray() ?: null;
    }

    public function reportData(?int $locationId, string $status): array
    {
        $builder = $this->db->table('parking_reservations r')
            ->select("r.plate AS plat, r.vehicle_type AS tipe, r.ended_at AS keluar,
                r.duration_hours AS durasi, r.cost AS biaya, l.name AS lokasi,
                CASE r.status WHEN 'reserved' THEN 'Menunggu validasi'
                    WHEN 'parking' THEN 'Parkir' WHEN 'completed' THEN 'Keluar'
                    WHEN 'expired' THEN 'Kedaluwarsa' ELSE 'Dibatalkan' END AS status", false)
            ->join('parking_locations l', 'l.id = r.location_id');
        if ($locationId !== null) {
            $builder->where('r.location_id', $locationId);
        }
        if ($status !== 'Semua') {
            $builder->where('r.status', $status);
        }
        $rows = $builder->orderBy('r.created_at', 'DESC')->get()->getResultArray();

        $summary = $this->db->table('parking_reservations')
            ->select("COUNT(*) AS total, SUM(status = 'parking') AS sedangParkir,
                SUM(status = 'completed') AS keluar,
                SUM(CASE WHEN status = 'completed' THEN cost ELSE 0 END) AS pendapatan", false);
        if ($locationId !== null) {
            $summary->where('location_id', $locationId);
        }

        return [
            'rows' => $rows,
            'summary' => array_map(
                static fn ($value): int => (int) ($value ?? 0),
                $summary->get()->getRowArray() ?? []
            ),
        ];
    }

    public function rupiah(int $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }

    public static function durationHours(int $elapsedSeconds): int
    {
        return max(1, (int) ceil(max(0, $elapsedSeconds) / 3600));
    }

    public static function parkingCost(string $vehicleType, int $durationHours, string $userType = 'mitra'): int
    {
        if ($userType === 'civitas') {
            return 0;
        }

        $rate = ['Motor' => 2000, 'Mobil' => 5000][$vehicleType] ?? 0;
        $subtotal = $rate * max(1, $durationHours);

        return (int) round($subtotal * ($durationHours >= 10 ? 0.9 : 1));
    }

    private function slot(int $capacity, int $occupied): array
    {
        return [
            'kapasitas' => $capacity,
            'terpakai' => $occupied,
            'tersedia' => max(0, $capacity - $occupied),
        ];
    }

    private function normalizePlate(string $plate): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', trim($plate)) ?? '');
        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{1,3})$/', $clean, $matches)) {
            return $matches[1] . ' ' . $matches[2] . ' ' . $matches[3];
        }

        return $clean;
    }

    private function validVehicle(string $plate, string $type): bool
    {
        $normalized = $this->normalizePlate($plate);

        return strlen($normalized) >= 4
            && strlen($normalized) <= 11
            && preg_match('/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/', $normalized) === 1
            && in_array($type, ['Mobil', 'Motor'], true);
    }

    private function rollbackError(string $message): array
    {
        $this->db->transRollback();

        return ['error' => $message];
    }
}
