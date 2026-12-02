<?php
require_once __DIR__ . '/../tools/session.php';
startParkirSession();
$role = $_GET['role'] ?? $_SESSION['_active_auth_role'] ?? $_SESSION['auth_role'] ?? '';
if (in_array($role, ['manager', 'faculty_admin'], true)) {
    activateParkirAuthContext($role);
}
require_once __DIR__ . '/../tools/parking.php';

if (!in_array($role, ['manager', 'faculty_admin'], true)) {
    $_SESSION['error'] = ['Silakan login untuk mengakses laporan parkir.'];
    header('Location: ../auth/login_admin.php');
    exit;
}
$pdo = getDB();
$admin = getAuthenticatedAdmin($pdo);
if (!$admin || $admin['role'] !== $role) {
    $_SESSION['error'] = ['Akun pengelola tidak aktif atau sesi sudah tidak berlaku.'];
    header('Location: ../auth/login_admin.php');
    exit;
}
expireParkingReservations($pdo);
$locations = getParkingLocations($pdo, false);
$locationId = null;
if ($role === 'faculty_admin') {
    $locationId = (int) ($admin['location_id'] ?? 0);
} else {
    $requestedLocation = filter_var($_GET['location_id'] ?? null, FILTER_VALIDATE_INT);
    if ($requestedLocation !== false && $requestedLocation !== null) {
        $locationId = $requestedLocation;
    }
}
$filter = $_GET['status'] ?? 'Semua';
$allowedStatuses = ['Semua', 'reserved', 'parking', 'completed', 'expired', 'cancelled'];
if (!in_array($filter, $allowedStatuses, true)) {
    $filter = 'Semua';
}

$where = [];
$params = [];
if ($locationId !== null) {
    $where[] = 'r.location_id = ?';
    $params[] = $locationId;
}
if ($filter !== 'Semua') {
    $where[] = 'r.status = ?';
    $params[] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$query = $pdo->prepare(
    "SELECT r.plate AS plat, r.vehicle_type AS tipe, r.ended_at AS keluar,
            r.duration_hours AS durasi, r.cost AS biaya, l.name AS lokasi,
            CASE r.status
                WHEN 'reserved' THEN 'Menunggu validasi'
                WHEN 'parking' THEN 'Parkir'
                WHEN 'completed' THEN 'Keluar'
                WHEN 'expired' THEN 'Kedaluwarsa'
                ELSE 'Dibatalkan'
            END AS status
     FROM parking_reservations r
     JOIN parking_locations l ON l.id = r.location_id{$whereSql}
     ORDER BY r.created_at DESC"
);
$query->execute($params);
$dataLaporan = $query->fetchAll();

$statsWhere = $locationId === null ? '' : ' WHERE location_id = ?';
$statsQuery = $pdo->prepare(
    "SELECT COUNT(*) AS total,
        SUM(status = 'parking') AS sedangParkir,
        SUM(status = 'completed') AS keluar,
        SUM(CASE WHEN status = 'completed' THEN cost ELSE 0 END) AS pendapatan
     FROM parking_reservations{$statsWhere}"
);
$statsQuery->execute($locationId === null ? [] : [$locationId]);
$stat = array_map(static fn($value): int => (int) ($value ?? 0), $statsQuery->fetch());
function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi Parkir | Universitas Pancasila</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" type="image/png" href="../assets/images/Logo UP.png">
</head>
<body>
<header class="navbar">
    <div style="display:flex;align-items:center;gap:12px;">
        <img src="../assets/images/Navbar.png" alt="Universitas Pancasila" style="height:42px;">
        <div class="brand-divider" style="height:30px;"></div>
        <div class="brand-text-block">
            <span class="brand-text-top">REKAPITULASI</span>
            <span class="brand-text-main" style="font-size:15px;">UNIVERSITAS PANCASILA</span>
        </div>
    </div>
    <nav aria-label="Navigasi utama">
        <a href="../index.php">← Beranda</a>
        <a href="<?= $role === 'manager' ? 'dashboard_manager.php' : 'dashboard_admin.php' ?>">Dashboard</a>
        <a href="laporan.php?role=<?= e($role) ?>" style="color:var(--up-blue);font-weight:700;">Laporan Parkir</a>
    </nav>
</header>
<main class="container">
    <section class="header">
        <div><h1>Laporan Parkir</h1><p>Rekap kendaraan dan pendapatan berdasarkan status transaksi.</p></div>
        <span class="badge">LAPORAN</span>
    </section>
    <section class="stats">
        <div class="stat-card"><p>Total Kendaraan</p><h2><?= $stat['total'] ?></h2></div>
        <div class="stat-card"><p>Sedang Parkir</p><h2><?= $stat['sedangParkir'] ?></h2></div>
        <div class="stat-card"><p>Total Pendapatan</p><h2><?= formatRupiah($stat['pendapatan']) ?></h2></div>
    </section>
    <section class="panel">
        <div class="report-top">
            <div><h2 style="margin-bottom:5px;">Rincian Kendaraan</h2><p class="muted" style="font-size:13px;">Pendapatan menjumlahkan biaya kendaraan berstatus Keluar.</p></div>
            <div class="form-actions no-print" style="margin-top:0;">
                <a href="<?= $role === 'manager' ? 'dashboard_manager.php' : 'dashboard_admin.php' ?>" class="button button-light">← Dashboard</a>
                <button type="button" class="button" onclick="window.print()">Cetak Laporan</button>
            </div>
        </div>
        <form method="get" class="filter no-print" style="margin-bottom:20px;">
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <?php if ($role === 'manager'): ?>
                <label for="location_id">Fakultas:</label>
                <select id="location_id" name="location_id">
                    <option value="">Semua lokasi</option>
                    <?php foreach ($locations as $location): ?>
                        <option value="<?= (int) $location['id'] ?>" <?= $locationId === (int) $location['id'] ? 'selected' : '' ?>>
                            <?= e($location['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <span>Lokasi: <?= e($_SESSION['user_data']['location_name'] ?? 'Fakultas Anda') ?></span>
            <?php endif; ?>
            <label for="status">Filter status:</label>
            <select id="status" name="status">
                <option value="Semua" <?= $filter === 'Semua' ? 'selected' : '' ?>>Semua</option>
                <option value="reserved" <?= $filter === 'reserved' ? 'selected' : '' ?>>Menunggu validasi</option>
                <option value="parking" <?= $filter === 'parking' ? 'selected' : '' ?>>Sedang parkir</option>
                <option value="completed" <?= $filter === 'completed' ? 'selected' : '' ?>>Selesai</option>
                <option value="expired" <?= $filter === 'expired' ? 'selected' : '' ?>>Kedaluwarsa</option>
                <option value="cancelled" <?= $filter === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <button class="button">Terapkan</button>
        </form>
        <div class="table-wrapper">
        <table>
            <thead><tr><th>No.</th><th>Plat Nomor</th><th>Tipe</th><th>Lokasi Parkir</th><th>Waktu Keluar (Lokal)</th><th>Durasi</th><th>Biaya</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (count($dataLaporan) === 0): ?>
                <tr><td colspan="8" style="text-align:center;padding:24px;">Tidak ada data untuk filter ini.</td></tr>
            <?php else: ?>
                <?php
                // DO-WHILE: menampilkan laporan minimal satu kali ketika data tersedia.
                // Dalam aplikasi web, pengulangan input dilakukan dengan kembali ke form dan submit ulang.
                $i = 0;
                do {
                    $kendaraan = $dataLaporan[$i];
                ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($kendaraan['plat']) ?></td>
                    <td><?= e($kendaraan['tipe']) ?></td>
                    <td><?= e($kendaraan['lokasi'] ?? DEFAULT_LOKASI_PARKIR) ?></td>
                    <td><?= e($kendaraan['keluar'] ?? '-') ?></td>
                    <td><?= formatDurasi((int) $kendaraan['durasi']) ?></td>
                    <td><?= formatRupiah((int) $kendaraan['biaya']) ?></td>
                    <td><span class="status <?= $kendaraan['status'] === 'Parkir' ? 'status-parkir' : 'status-keluar' ?>"><?= e($kendaraan['status']) ?></span></td>
                </tr>
                <?php
                    $i++;
                } while ($i < count($dataLaporan));
                ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
        <p class="muted" style="font-size:12px;margin-top:15px;">Jumlah pada filter ini: <?= count($dataLaporan) ?> kendaraan.</p>
    </section>
    <section class="panel">
        <h2>Ringkasan Pendapatan</h2>
        <div class="row"><span>Total kendaraan selesai </span><strong><?= $stat['keluar'] ?> kendaraan</strong></div>
        <div class="row"><span>Total pendapatan kendaraan keluar </span><strong><?= formatRupiah($stat['pendapatan']) ?></strong></div>
        <p class="muted" style="font-size:12px;line-height:1.6;margin-top:15px;">Durasi dihitung otomatis dari waktu masuk hingga kendaraan keluar. Setiap bagian jam yang sudah dimulai dihitung sebagai satu jam.</p>
    </section>
</main>
<footer class="footer">PARKIRKU &middot; Universitas Pancasila &middot; PBW Kelompok 5</footer>
</body>
</html>
