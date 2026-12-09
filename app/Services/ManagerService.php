<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class ManagerService
{
    private BaseConnection $db;
    private ParkingService $parking;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->parking = new ParkingService($this->db);
    }

    public function facultyDashboard(int $locationId): array
    {
        $location = $this->db->query(
            'SELECT id, name, capacity_car, capacity_motor FROM parking_locations WHERE id = ? AND active = 1',
            [$locationId]
        )->getRowArray();
        if (! $location) {
            return [];
        }

        $this->parking->expireReservations();
        $reservations = $this->db->query(
            "SELECT r.*, l.name AS location_name
             FROM parking_reservations r
             JOIN parking_locations l ON l.id = r.location_id
             WHERE r.location_id = ?
             ORDER BY FIELD(r.status, 'reserved', 'parking', 'completed', 'expired', 'cancelled'),
                 r.created_at DESC LIMIT 100",
            [$locationId]
        )->getResultArray();
        $stats = $this->db->query(
            "SELECT COUNT(*) AS total,
                SUM(status = 'reserved' AND expires_at > NOW()) AS reserved,
                SUM(status = 'parking') AS parking,
                SUM(status = 'completed') AS completed,
                SUM(CASE WHEN status = 'completed' THEN cost ELSE 0 END) AS revenue
             FROM parking_reservations WHERE location_id = ?",
            [$locationId]
        )->getRowArray();

        return [
            'location' => $location,
            'availability' => $this->parking->availability($locationId),
            'reservations' => $reservations,
            'stat' => $this->asInts($stats ?? []),
        ];
    }

    public function managerDashboard(): array
    {
        $this->parking->expireReservations();
        $locations = $this->parking->locations(false);
        $activeLocations = array_values(array_filter(
            $locations,
            static fn (array $location): bool => (int) $location['active'] === 1
        ));
        $metrics = [];
        foreach ($activeLocations as $location) {
            $metrics[] = [
                'location' => $location,
                'availability' => $this->parking->availability((int) $location['id']),
            ];
        }
        $summary = $this->db->query(
            "SELECT COUNT(*) AS total,
                SUM(status = 'reserved' AND expires_at > NOW()) AS reserved,
                SUM(status = 'parking') AS parking,
                SUM(status = 'completed') AS completed,
                SUM(CASE WHEN status = 'completed' THEN cost ELSE 0 END) AS revenue
             FROM parking_reservations"
        )->getRowArray();
        $admins = $this->db->query(
            "SELECT a.id, a.username, a.nama, a.active, a.location_id,
                    l.name AS location_name
             FROM users_admin a LEFT JOIN parking_locations l ON l.id = a.location_id
             WHERE a.role = 'faculty_admin' ORDER BY l.name, a.nama"
        )->getResultArray();
        $reports = $this->db->query(
            "SELECT r.plate, r.vehicle_type, r.user_name, r.status, r.created_at,
                    r.started_at, r.ended_at, r.duration_hours, r.cost, l.name AS location_name
             FROM parking_reservations r JOIN parking_locations l ON l.id = r.location_id
             ORDER BY r.created_at DESC LIMIT 100"
        )->getResultArray();

        return [
            'locations' => $locations,
            'activeLocations' => $activeLocations,
            'locationMetrics' => $metrics,
            'summary' => $this->asInts($summary ?? []),
            'adminRows' => $admins,
            'reportRows' => $reports,
        ];
    }

    public function handle(array $input): array
    {
        $type = $this->text($input, 'form_type');
        if ($type === 'create_location' || $type === 'update_location') {
            return $this->handleLocation($input, $type);
        }
        if ($type === 'create_faculty_admin') {
            return $this->createFacultyAdmin($input);
        }
        if ($type === 'toggle_admin') {
            return $this->toggleAdmin($input);
        }
        if ($type === 'reassign_admin') {
            return $this->reassignAdmin($input);
        }

        return ['errors' => ['Jenis permintaan tidak dikenali.']];
    }

    private function handleLocation(array $input, string $type): array
    {
        $name = $this->text($input, 'name');
        $cars = filter_var($input['capacity_car'] ?? null, FILTER_VALIDATE_INT);
        $motorcycles = filter_var($input['capacity_motor'] ?? null, FILTER_VALIDATE_INT);
        $id = filter_var($input['location_id'] ?? null, FILTER_VALIDATE_INT);
        $active = ($input['active'] ?? null) === '1' ? 1 : 0;
        $errors = [];
        if ($name === '' || strlen($name) > 120) {
            $errors[] = 'Nama lokasi wajib diisi (maksimal 120 karakter).';
        }
        if ($cars === false || $motorcycles === false || $cars < 0 || $motorcycles < 0
            || $cars > 5000 || $motorcycles > 5000) {
            $errors[] = 'Kapasitas harus berupa bilangan bulat antara 0 dan 5000.';
        }
        if ($type === 'update_location' && ($id === false || $id === null)) {
            $errors[] = 'Lokasi yang akan diperbarui tidak valid.';
        }
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $duplicate = $this->db->query(
            'SELECT id FROM parking_locations WHERE name = ? AND (? IS NULL OR id <> ?) LIMIT 1',
            [$name, $type === 'update_location' ? $id : null, $type === 'update_location' ? $id : null]
        )->getRowArray();
        if ($duplicate) {
            return ['errors' => ['Nama lokasi tersebut sudah digunakan.']];
        }

        if ($type === 'create_location') {
            $this->db->table('parking_locations')->insert([
                'name' => $name, 'capacity_car' => $cars, 'capacity_motor' => $motorcycles,
            ]);

            return ['success' => 'Lokasi parkir baru berhasil ditambahkan.'];
        }

        $this->db->transBegin();
        try {
            $location = $this->db->query(
                'SELECT id FROM parking_locations WHERE id = ? FOR UPDATE',
                [(int) $id]
            )->getRowArray();
            if (! $location) {
                return $this->rollbackError(['Lokasi parkir tidak ditemukan.']);
            }
            $occupied = $this->db->query(
                "SELECT SUM(vehicle_type = 'Mobil') AS cars, SUM(vehicle_type = 'Motor') AS motorcycles
                 FROM parking_reservations WHERE location_id = ?
                 AND (status = 'parking' OR (status = 'reserved' AND expires_at > NOW()))",
                [(int) $id]
            )->getRowArray();
            if ($cars < (int) ($occupied['cars'] ?? 0)
                || $motorcycles < (int) ($occupied['motorcycles'] ?? 0)) {
                return $this->rollbackError([
                    'Kapasitas tidak boleh lebih kecil dari slot yang sudah direservasi atau sedang digunakan.',
                ]);
            }
            if ($active === 0 && ((int) ($occupied['cars'] ?? 0) > 0
                || (int) ($occupied['motorcycles'] ?? 0) > 0)) {
                return $this->rollbackError([
                    'Lokasi tidak dapat dinonaktifkan selama masih ada reservasi aktif atau kendaraan parkir.',
                ]);
            }
            if ($active === 0) {
                $admins = (int) $this->db->query(
                    "SELECT COUNT(*) AS total FROM users_admin
                     WHERE location_id = ? AND role = 'faculty_admin' AND active = 1",
                    [(int) $id]
                )->getRow('total');
                if ($admins > 0) {
                    return $this->rollbackError([
                        'Pindahkan atau nonaktifkan admin fakultas sebelum menonaktifkan lokasi.',
                    ]);
                }
            }

            $this->db->table('parking_locations')->where('id', (int) $id)->update([
                'name' => $name,
                'capacity_car' => $cars,
                'capacity_motor' => $motorcycles,
                'active' => $active,
            ]);
            $this->db->transCommit();

            return ['success' => 'Data lokasi parkir berhasil diperbarui.'];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function createFacultyAdmin(array $input): array
    {
        $username = $this->text($input, 'username');
        $name = $this->text($input, 'name');
        $password = $this->text($input, 'password');
        $locationId = filter_var($input['location_id'] ?? null, FILTER_VALIDATE_INT);
        $errors = [];
        if (! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        if ($name === '' || strlen($name) > 150) {
            $errors[] = 'Nama admin fakultas wajib diisi (maksimal 150 karakter).';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password admin minimal 8 karakter.';
        }
        if ($locationId === false || $locationId === null) {
            $errors[] = 'Pilih lokasi fakultas untuk akun admin.';
        } elseif (! $this->db->table('parking_locations')->where('id', $locationId)->where('active', 1)->countAllResults()) {
            $errors[] = 'Lokasi fakultas tidak aktif atau tidak ditemukan.';
        }
        if ($errors !== []) {
            return ['errors' => $errors];
        }
        if ($this->db->table('users_admin')->where('username', $username)->countAllResults()) {
            return ['errors' => ['Username sudah digunakan.']];
        }
        $this->db->table('users_admin')->insert([
            'username' => $username,
            'nama' => $name,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'faculty_admin',
            'location_id' => (int) $locationId,
            'active' => 1,
        ]);

        return ['success' => 'Akun Admin Parkir Fakultas berhasil dibuat.'];
    }

    private function toggleAdmin(array $input): array
    {
        $id = filter_var($input['admin_id'] ?? null, FILTER_VALIDATE_INT);
        $active = filter_var($input['active'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || ! in_array($active, [0, 1], true)) {
            return ['errors' => ['Perubahan status akun tidak valid.']];
        }
        $this->db->table('users_admin')
            ->where('id', (int) $id)->where('role', 'faculty_admin')
            ->update(['active' => $active]);
        if ($this->db->affectedRows() !== 1) {
            return ['errors' => ['Akun admin fakultas tidak ditemukan atau statusnya tidak berubah.']];
        }

        return ['success' => $active === 1 ? 'Akun admin diaktifkan.' : 'Akun admin dinonaktifkan.'];
    }

    private function reassignAdmin(array $input): array
    {
        $adminId = filter_var($input['admin_id'] ?? null, FILTER_VALIDATE_INT);
        $locationId = filter_var($input['location_id'] ?? null, FILTER_VALIDATE_INT);
        if ($adminId === false || $adminId === null || $locationId === false || $locationId === null) {
            return ['errors' => ['Akun admin atau lokasi tugas tidak valid.']];
        }
        if (! $this->db->table('parking_locations')->where('id', $locationId)->where('active', 1)->countAllResults()) {
            return ['errors' => ['Lokasi tugas harus aktif.']];
        }
        $assignment = $this->db->query(
            "SELECT a.location_id,
                (SELECT COUNT(*) FROM parking_reservations r
                 WHERE r.location_id = a.location_id
                   AND (r.status = 'parking' OR (r.status = 'reserved' AND r.expires_at > NOW()))) AS active_vehicles
             FROM users_admin a WHERE a.id = ? AND a.role = 'faculty_admin'",
            [(int) $adminId]
        )->getRowArray();
        if (! $assignment) {
            return ['errors' => ['Admin fakultas tidak ditemukan.']];
        }
        if ((int) $assignment['location_id'] !== (int) $locationId && (int) $assignment['active_vehicles'] > 0) {
            return ['errors' => ['Admin tidak dapat dipindahkan selama lokasi tugasnya masih memiliki reservasi aktif atau kendaraan yang parkir.']];
        }

        $this->db->table('users_admin')->where('id', (int) $adminId)
            ->where('role', 'faculty_admin')->update(['location_id' => (int) $locationId]);
        if ($this->db->affectedRows() !== 1) {
            return ['errors' => ['Admin fakultas tidak ditemukan atau lokasi tugasnya tidak berubah.']];
        }

        return ['success' => 'Lokasi tugas admin fakultas berhasil diperbarui.'];
    }

    private function rollbackError(array $errors): array
    {
        $this->db->transRollback();

        return ['errors' => $errors];
    }

    private function text(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function asInts(array $row): array
    {
        return array_map(static fn ($value): int => (int) ($value ?? 0), $row);
    }
}
