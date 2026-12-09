<?php

declare(strict_types=1);

$fixtureDatabase = 'parkirku_ci4_fixture_t14_1';
$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';
$database = getenv('DB_NAME') ?: '';

if ($database !== $fixtureDatabase) {
    fwrite(STDERR, "Refusing cleanup: DB_NAME does not identify the isolated fixture.\n");
    exit(2);
}

$db = new PDO(
    'mysql:host=' . $host . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . $database . ';charset=utf8mb4',
    $username,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$selectedDatabase = $db->query('SELECT DATABASE()')->fetchColumn();
if ($selectedDatabase !== $fixtureDatabase) {
    fwrite(STDERR, "Refusing cleanup: SELECT DATABASE() did not confirm the isolated fixture.\n");
    exit(3);
}

$kind = $argv[1] ?? '';
if ($kind === 'member') {
    $npm = $argv[2] ?? '';
    if (! preg_match('/^T142[A-Z0-9-]{8,16}$/', $npm)) {
        fwrite(STDERR, "Refusing cleanup: invalid test-generated Civitas identifier.\n");
        exit(4);
    }

    $deleteReservations = $db->prepare(
        "DELETE FROM parking_reservations WHERE user_type = 'civitas' AND user_ref = ?",
    );
    $deleteReservations->execute([$npm]);
    $deleteMember = $db->prepare('DELETE FROM users_civitas WHERE npm = ?');
    $deleteMember->execute([$npm]);
    echo 'Fixture-only cleanup complete: member rows=' . $deleteMember->rowCount()
        . ', reservation rows=' . $deleteReservations->rowCount() . PHP_EOL;
    exit(0);
}

if ($kind === 'mitra') {
    $email = $argv[2] ?? '';
    if (! preg_match('/^t142-mitra-[0-9]{16}@example\.invalid$/', $email)) {
        fwrite(STDERR, "Refusing cleanup: invalid test-generated Mitra email.\n");
        exit(4);
    }

    $findMitra = $db->prepare('SELECT id_mitra FROM users_mitra WHERE email = ?');
    $findMitra->execute([$email]);
    $mitraId = $findMitra->fetchColumn();
    if ($mitraId !== false) {
        $deleteReservations = $db->prepare(
            "DELETE FROM parking_reservations WHERE user_type = 'mitra' AND user_ref = ?",
        );
        $deleteReservations->execute([$mitraId]);
        $deleteMitra = $db->prepare('DELETE FROM users_mitra WHERE id_mitra = ? AND email = ?');
        $deleteMitra->execute([$mitraId, $email]);
        echo 'Fixture-only cleanup complete: Mitra rows=' . $deleteMitra->rowCount()
            . ', reservation rows=' . $deleteReservations->rowCount() . PHP_EOL;
    } else {
        echo "Fixture-only cleanup complete: no matching Mitra record.\n";
    }
    exit(0);
}

if ($kind === 'manager') {
    $adminUsername = $argv[2] ?? '';
    $locationName = $argv[3] ?? '';
    $noCsrfLocationName = $argv[4] ?? '';
    if (! preg_match('/^t142-[a-f0-9]{10}$/', $adminUsername)
        || ! preg_match('/^T14\.2 Validation [a-f0-9]{10}$/', $locationName)
        || ! preg_match('/^T14\.2 No-CSRF [a-f0-9]{10}$/', $noCsrfLocationName)) {
        fwrite(STDERR, "Refusing cleanup: invalid test-generated Manager identifiers.\n");
        exit(5);
    }

    $deleteAdmin = $db->prepare(
        "DELETE FROM users_admin WHERE username = ? AND role = 'faculty_admin'",
    );
    $deleteAdmin->execute([$adminUsername]);
    $deleteLocation = $db->prepare('DELETE FROM parking_locations WHERE name = ?');
    $deleteLocation->execute([$locationName]);
    $deleteNoCsrfLocation = $db->prepare('DELETE FROM parking_locations WHERE name = ?');
    $deleteNoCsrfLocation->execute([$noCsrfLocationName]);
    echo 'Fixture-only cleanup complete: admin rows=' . $deleteAdmin->rowCount()
        . ', location rows=' . ($deleteLocation->rowCount() + $deleteNoCsrfLocation->rowCount()) . PHP_EOL;
    exit(0);
}

fwrite(STDERR, "Cleanup kind must be member or manager.\n");
exit(1);
