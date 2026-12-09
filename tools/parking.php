<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function expireParkingReservations(PDO $pdo): void
{
    $pdo->exec(
        "UPDATE parking_reservations
         SET status = 'expired'
         WHERE status = 'reserved' AND expires_at <= NOW()"
    );
}

function getParkingLocations(PDO $pdo, bool $activeOnly = true): array
{
    $sql = 'SELECT id, name, capacity_car, capacity_motor, active FROM parking_locations';
    if ($activeOnly) {
        $sql .= ' WHERE active = 1';
    }
    $sql .= ' ORDER BY name';

    return $pdo->query($sql)->fetchAll();
}

function getParkingAvailability(PDO $pdo, int $locationId): array
{
    $statement = $pdo->prepare(
        "SELECT vehicle_type, COUNT(*) AS occupied
         FROM parking_reservations
         WHERE location_id = ?
           AND (
               status = 'parking'
               OR (status = 'reserved' AND expires_at > NOW())
           )
         GROUP BY vehicle_type"
    );
    $statement->execute([$locationId]);
    $occupied = ['Mobil' => 0, 'Motor' => 0];
    foreach ($statement->fetchAll() as $row) {
        $occupied[$row['vehicle_type']] = (int) $row['occupied'];
    }

    $locationStatement = $pdo->prepare(
        'SELECT capacity_car, capacity_motor FROM parking_locations WHERE id = ? AND active = 1'
    );
    $locationStatement->execute([$locationId]);
    $location = $locationStatement->fetch();
    if (!$location) {
        return [];
    }

    return [
        'Mobil' => [
            'kapasitas' => (int) $location['capacity_car'],
            'terpakai' => $occupied['Mobil'],
            'tersedia' => max(0, (int) $location['capacity_car'] - $occupied['Mobil']),
        ],
        'Motor' => [
            'kapasitas' => (int) $location['capacity_motor'],
            'terpakai' => $occupied['Motor'],
            'tersedia' => max(0, (int) $location['capacity_motor'] - $occupied['Motor']),
        ],
    ];
}

function getActiveUserReservation(PDO $pdo, string $userType, string $userRef): ?array
{
    $statement = $pdo->prepare(
        "SELECT r.*, l.name AS location_name
         FROM parking_reservations r
         JOIN parking_locations l ON l.id = r.location_id
         WHERE r.user_type = ? AND r.user_ref = ?
           AND (
               r.status = 'parking'
               OR (r.status = 'reserved' AND r.expires_at > NOW())
           )
         ORDER BY r.id DESC
         LIMIT 1"
    );
    $statement->execute([$userType, $userRef]);
    $reservation = $statement->fetch();

    return $reservation ?: null;
}

function getAuthenticatedAdmin(PDO $pdo): ?array
{
    $userId = filter_var($_SESSION['user_data']['id'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null) {
        return null;
    }

    $statement = $pdo->prepare(
        'SELECT a.id, a.nama, a.username, a.role, a.location_id, a.active, l.name AS location_name
         FROM users_admin a
         LEFT JOIN parking_locations l ON l.id = a.location_id
         WHERE a.id = ? AND a.active = 1 LIMIT 1'
    );
    $statement->execute([$userId]);
    $admin = $statement->fetch();
    if (!$admin || $admin['role'] !== ($_SESSION['auth_role'] ?? '')
        || ($admin['role'] === 'faculty_admin' && $admin['location_id'] === null)) {
        return null;
    }

    $_SESSION['user_data']['role'] = $admin['role'];
    $_SESSION['user_data']['location_id'] = $admin['location_id'] === null
        ? null
        : (int) $admin['location_id'];
    $_SESSION['user_data']['location_name'] = $admin['location_name'];

    return $admin;
}

