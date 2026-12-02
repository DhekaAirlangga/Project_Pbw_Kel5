<?php
require_once __DIR__ . '/../tools/session.php';
startParkirSession();
activateParkirAuthContext('faculty_admin');
require_once __DIR__ . '/../tools/parking.php';
$pdo = getDB();
$admin = getAuthenticatedAdmin($pdo);

if ($admin && $admin['role'] === 'manager') {
    header('Location: dashboard_manager.php');
    exit;
}
if (!$admin || $admin['role'] !== 'faculty_admin') {
    $_SESSION['error'] = ['Silakan login menggunakan akun Admin Parkir Fakultas.'];
    header('Location: ../auth/login_admin.php');
    exit;
}

$user = $admin;
$locationId = (int) ($user['location_id'] ?? 0);
expireParkingReservations($pdo);
$locationQuery = $pdo->prepare(
    'SELECT id, name, capacity_car, capacity_motor FROM parking_locations WHERE id = ? AND active = 1'
);
$locationQuery->execute([$locationId]);
$location = $locationQuery->fetch();
if (!$location) {
    http_response_code(403);
    exit('Lokasi tugas petugas tidak tersedia.');
}

$availability = getParkingAvailability($pdo, $locationId);
$reservationQuery = $pdo->prepare(
    "SELECT r.*, l.name AS location_name
     FROM parking_reservations r
     JOIN parking_locations l ON l.id = r.location_id
     WHERE r.location_id = ?
     ORDER BY FIELD(r.status, 'reserved', 'parking', 'completed', 'expired', 'cancelled'), r.created_at DESC
     LIMIT 100"
);
$reservationQuery->execute([$locationId]);
$reservations = $reservationQuery->fetchAll();
$countsQuery = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'reserved' AND expires_at > NOW()) AS reserved,
        SUM(status = 'parking') AS parking,
        SUM(status = 'completed') AS completed,
        SUM(CASE WHEN status = 'completed' THEN cost ELSE 0 END) AS revenue
     FROM parking_reservations WHERE location_id = ?"
);
$countsQuery->execute([$locationId]);
$stat = $countsQuery->fetch();
$stat = array_map(static fn($value): int => (int) ($value ?? 0), $stat);
$csrfToken = $_SESSION['parking_csrf'] ??= bin2hex(random_bytes(32));
$pesanError = $_SESSION['error'] ?? [];
$pesanSukses = $_SESSION['sukses'] ?? '';
unset($_SESSION['error'], $_SESSION['sukses']);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operasional Petugas | Universitas Pancasila</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" type="image/png" href="../assets/images/Logo UP.png">
</head>
<body style="background:#f8fafc;">

<!-- NAVBAR ADMIN -->
<header class="navbar-wrapper">
    <div class="navbar-container">
        <a href="../index.php?beranda=1" class="brand-link">
            <img src="../assets/images/Navbar.png" alt="Universitas Pancasila" class="brand-navbar-img">
            <div class="brand-divider"></div>
            <div class="brand-text-block">
                <span class="brand-text-top">OPERASIONAL GERBANG</span>
                <span class="brand-text-main">UNIVERSITAS PANCASILA</span>
            </div>
        </a>

        <div style="display:flex;align-items:center;gap:12px;">
            <div class="role-badge-pill" style="background:#dbeafe;color:var(--up-blue);border-color:#bfdbfe;">
                <span>🛡️</span>
                <span><?= e($user['nama']) ?></span>
            </div>
            <a href="../index.php?beranda=1" class="btn btn-outline" style="padding:6px 12px;font-size:12.5px;">Beranda Utama</a>
            <a href="laporan.php?role=faculty_admin" class="btn btn-outline" style="padding:6px 12px;font-size:12.5px;">Rekap Fakultas</a>
            <a href="../auth/logout.php?role=faculty_admin" class="btn btn-danger" style="padding:6px 12px;font-size:12.5px;">Logout</a>
        </div>
    </div>
</header>

<main class="container-boxed" style="padding:40px 24px;">

    <!-- Flash Alerts -->
    <?php if ($pesanSukses !== ''): ?>
        <div class="alert-box success" role="status">
            <span style="font-size:20px;">✓</span>
            <div><?= e($pesanSukses) ?></div>
        </div>
    <?php endif; ?>

    <?php if (count($pesanError) > 0): ?>
        <div class="alert-box danger" role="alert">
            <span style="font-size:20px;">⚠</span>
            <div>
                <strong>Pemberitahuan:</strong>
                <?php foreach ($pesanError as $err): ?>
                    <div>• <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Header Section -->
    <div class="portal-top-bar" style="border-bottom:none;margin-bottom:18px;">
        <div class="portal-top-title">
            <h1 style="font-size:26px;font-weight:800;color:var(--up-blue);margin-bottom:4px;">
                Admin Parkir · <?= e($location['name']) ?>
            </h1>
            <p>Validasi reservasi dan pengelolaan kendaraan di lokasi tugas Anda.</p>
        </div>
        <div style="display:flex;gap:10px;">
            <a href="laporan.php" class="btn btn-primary">
                <span>📑</span>
                <span>Lihat Laporan</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="stats-grid">
        <div class="stat-item primary">
            <p>Total Reservasi</p>
            <h3><?= $stat['total'] ?></h3>
        </div>
        <div class="stat-item success">
            <p>Menunggu Validasi</p>
            <h3><?= $stat['reserved'] ?></h3>
        </div>
        <div class="stat-item danger">
            <p>Sedang Parkir</p>
            <h3><?= $stat['parking'] ?></h3>
        </div>
        <div class="stat-item">
            <p>Pendapatan Tercatat</p>
            <h3 style="color:var(--up-blue);font-size:22px;"><?= formatRupiah($stat['revenue']) ?></h3>
        </div>
    </div>

    <div class="capacity-grid">
        <?php foreach (['Mobil', 'Motor'] as $vehicleType): ?>
            <?php
            $slot = $availability[$vehicleType];
            $percent = $slot['kapasitas'] > 0
                ? (int) round(($slot['terpakai'] / $slot['kapasitas']) * 100)
                : 0;
            ?>
            <div class="capacity-card">
                <div class="capacity-header">
                    <h4>Kapasitas <?= e($vehicleType) ?> · <?= e($location['name']) ?></h4>
                    <span class="badge-tag"><?= $slot['tersedia'] ?> / <?= $slot['kapasitas'] ?> slot tersedia</span>
                </div>
                <div class="capacity-bar">
                    <div class="capacity-fill <?= $vehicleType === 'Motor' ? 'fill-motor' : '' ?>" style="width: <?= min(100, $percent) ?>%;"></div>
                </div>
                <div class="capacity-details">
                    <span>Terpakai atau direservasi: <?= $slot['terpakai'] ?> (<?= $percent ?>%)</span>
                    <span>Sisa: <?= $slot['tersedia'] ?> slot</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="panel-box" id="reservations">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
            <div>
                <h3 class="panel-title">Reservasi dan Kendaraan · <?= e($location['name']) ?></h3>
                <p style="color:#64748b;font-size:13px;">Validasi plat dan tipe kendaraan sebelum memilih Mulai Parkir.</p>
            </div>
            <a href="laporan.php" class="btn btn-outline">Laporan Fakultas</a>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Plat</th>
                        <th>Nama Pengguna</th>
                        <th>Tipe</th>
                        <th>Status</th>
                        <th>Waktu Reservasi / Masuk</th>
                        <th>Durasi</th>
                        <th>Biaya</th>
                        <th>Validasi / Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$reservations): ?>
                    <tr><td colspan="8" style="text-align:center;padding:30px;color:#94a3b8;">Belum ada reservasi di fakultas ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($reservations as $reservation): ?>
                        <?php
                        $statusLabels = [
                            'reserved' => 'Menunggu validasi',
                            'parking' => 'Sedang parkir',
                            'completed' => 'Selesai',
                            'expired' => 'Kedaluwarsa',
                            'cancelled' => 'Dibatalkan',
                        ];
                        ?>
                        <tr>
                            <td><strong><?= e($reservation['plate']) ?></strong></td>
                            <td><?= e($reservation['user_name']) ?></td>
                            <td><?= e($reservation['vehicle_type']) ?></td>
                            <td><?= e($statusLabels[$reservation['status']] ?? $reservation['status']) ?></td>
                            <td><?= e($reservation['started_at'] ?? $reservation['created_at']) ?></td>
                            <td><?= $reservation['duration_hours'] === null ? '—' : formatDurasi((int) $reservation['duration_hours']) ?></td>
                            <td><?= formatRupiah((int) $reservation['cost']) ?></td>
                            <td>
                                <?php if ($reservation['status'] === 'reserved'): ?>
                                    <form action="../actions/parking_operations.php" method="post" class="reservation-validate-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                        <input type="hidden" name="operation" value="start">
                                        <input type="text" name="plate" value="<?= e($reservation['plate']) ?>" aria-label="Validasi nomor polisi" required>
                                        <select name="vehicle_type" aria-label="Validasi tipe kendaraan" required>
                                            <option value="Motor" <?= $reservation['vehicle_type'] === 'Motor' ? 'selected' : '' ?>>Motor</option>
                                            <option value="Mobil" <?= $reservation['vehicle_type'] === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary">Mulai Parkir</button>
                                    </form>
                                    <small>Berlaku sampai <?= e($reservation['expires_at']) ?></small>
                                <?php elseif ($reservation['status'] === 'parking'): ?>
                                    <form action="../actions/parking_operations.php" method="post" onsubmit="return confirm('Konfirmasi kendaraan keluar?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                        <input type="hidden" name="operation" value="finish">
                                        <button type="submit" class="btn btn-danger">Selesaikan Parkir</button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<footer class="site-footer">
    <div class="footer-bottom" style="margin-top:0;">
        PARKIRKU &copy; <?= date('Y') ?> Universitas Pancasila &middot; PBW Kelompok 5
    </div>
</footer>

<script>
    document.querySelectorAll('.reservation-validate-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const plate = form.elements.plate.value;
            if (!confirm('Nomor polisi dan jenis kendaraan sudah cocok untuk ' + plate + '?')) {
                event.preventDefault();
            }
        });
    });
</script>
</body>
</html>
