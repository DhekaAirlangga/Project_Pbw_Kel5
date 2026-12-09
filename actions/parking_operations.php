<?php
require_once __DIR__ . '/../tools/session.php';
startParkirSession();
activateParkirAuthContext('faculty_admin');
require_once __DIR__ . '/../tools/parking.php';

$redirect = '../dashboard/dashboard_admin.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
    || ($_SESSION['auth_role'] ?? '') !== 'faculty_admin') {
    http_response_code(403);
    exit('Akses operasi parkir ditolak.');
}
$pdo = getDB();
$admin = getAuthenticatedAdmin($pdo);
if (!$admin || $admin['role'] !== 'faculty_admin' || $admin['location_id'] === null) {
    http_response_code(403);
    exit('Akun petugas tidak aktif atau tidak memiliki lokasi tugas.');
}
$locationId = (int) $admin['location_id'];

$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || !isset($_SESSION['parking_csrf'])
    || !hash_equals($_SESSION['parking_csrf'], $csrf)) {
    $_SESSION['error'] = ['Sesi formulir kedaluwarsa. Muat ulang dashboard lalu coba lagi.'];
    header('Location: ' . $redirect);
    exit;
}

$reservationId = filter_var($_POST['reservation_id'] ?? null, FILTER_VALIDATE_INT);
$operation = $_POST['operation'] ?? '';
if ($reservationId === false || $reservationId === null
    || !in_array($operation, ['start', 'finish'], true)) {
    $_SESSION['error'] = ['Permintaan operasi parkir tidak valid.'];
    header('Location: ' . $redirect);
    exit;
}

expireParkingReservations($pdo);
$pdo->beginTransaction();
$select = $pdo->prepare(
    'SELECT * FROM parking_reservations
     WHERE id = ? AND location_id = ? FOR UPDATE'
);
$select->execute([$reservationId, $locationId]);
$reservation = $select->fetch();

if (!$reservation) {
    $pdo->rollBack();
    $_SESSION['error'] = ['Reservasi tidak ditemukan di lokasi tugas Anda.'];
    header('Location: ' . $redirect);
    exit;
}

if ($operation === 'start') {
    $submittedPlate = normalisasiPlat(trim((string) ($_POST['plate'] ?? '')));
    $submittedType = trim((string) ($_POST['vehicle_type'] ?? ''));
    if ($reservation['status'] !== 'reserved') {
        $pdo->rollBack();
        $_SESSION['error'] = ['Reservasi sudah kedaluwarsa atau sudah diproses.'];
    } elseif ($submittedPlate !== $reservation['plate']
        || $submittedType !== $reservation['vehicle_type']) {
        $pdo->rollBack();
        $_SESSION['error'] = ['Validasi gagal. Cocokkan nomor polisi dan jenis kendaraan dengan reservasi.'];
    } else {
        $update = $pdo->prepare(
            "UPDATE parking_reservations
             SET status = 'parking', started_at = NOW()
             WHERE id = ? AND status = 'reserved'"
        );
        $update->execute([$reservationId]);
        $pdo->commit();
        $_SESSION['sukses'] = 'Kendaraan ' . $reservation['plate'] . ' mulai parkir.';
    }
} else {
    if ($reservation['status'] !== 'parking') {
        $pdo->rollBack();
        $_SESSION['error'] = ['Kendaraan ini tidak sedang berstatus parkir.'];
    } else {
        $elapsedQuery = $pdo->prepare(
            'SELECT NOW() AS ended_at, TIMESTAMPDIFF(SECOND, ?, NOW()) AS elapsed'
        );
        $elapsedQuery->execute([$reservation['started_at']]);
        $endTime = $elapsedQuery->fetch();
        $elapsed = max(0, (int) $endTime['elapsed']);
        $duration = hitungDurasiParkir(0, $elapsed);
        $cost = hitungBiayaParkir($reservation['vehicle_type'], $duration);
        $update = $pdo->prepare(
            "UPDATE parking_reservations
             SET status = 'completed', ended_at = ?, duration_hours = ?, cost = ?
             WHERE id = ? AND status = 'parking'"
        );
        $update->execute([$endTime['ended_at'], $duration, $cost, $reservationId]);
        $pdo->commit();
        $_SESSION['sukses'] = 'Kendaraan ' . $reservation['plate'] . ' selesai parkir. Total biaya: ' . formatRupiah($cost) . '.';
    }
}

header('Location: ' . $redirect . '#reservations');
exit;
