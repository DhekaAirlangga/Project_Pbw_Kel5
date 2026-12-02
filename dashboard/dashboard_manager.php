<?php
require_once __DIR__ . '/../tools/session.php';
startParkirSession();
activateParkirAuthContext('manager');
require_once __DIR__ . '/../tools/parking.php';
$pdo = getDB();
$admin = getAuthenticatedAdmin($pdo);

if (!$admin || $admin['role'] !== 'manager') {
    if ($admin && $admin['role'] === 'faculty_admin') {
        header('Location: dashboard_admin.php');
        exit;
    }
    $_SESSION['error'] = ['Silakan login menggunakan akun Manager Parkir.'];
    header('Location: ../auth/login_admin.php');
    exit;
}

$csrfToken = $_SESSION['manager_csrf'] ??= bin2hex(random_bytes(32));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $formType = $_POST['form_type'] ?? '';
    $errors = [];
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($formType === 'create_location' || $formType === 'update_location') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $capacityCar = filter_var($_POST['capacity_car'] ?? null, FILTER_VALIDATE_INT);
        $capacityMotor = filter_var($_POST['capacity_motor'] ?? null, FILTER_VALIDATE_INT);
        $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
        $active = isset($_POST['active']) && $_POST['active'] === '1' ? 1 : 0;
        if ($name === '' || strlen($name) > 120) {
            $errors[] = 'Nama lokasi wajib diisi (maksimal 120 karakter).';
        }
        if ($capacityCar === false || $capacityMotor === false
            || $capacityCar < 0 || $capacityMotor < 0
            || $capacityCar > 5000 || $capacityMotor > 5000) {
            $errors[] = 'Kapasitas harus berupa bilangan bulat antara 0 dan 5000.';
        }
        if ($formType === 'update_location' && ($locationId === false || $locationId === null)) {
            $errors[] = 'Lokasi yang akan diperbarui tidak valid.';
        }
        if (!$errors) {
            $duplicate = $pdo->prepare(
                'SELECT id FROM parking_locations WHERE name = ? AND (? IS NULL OR id <> ?) LIMIT 1'
            );
            $excludeId = $formType === 'update_location' ? $locationId : null;
            $duplicate->execute([$name, $excludeId, $excludeId]);
            if ($duplicate->fetch()) {
                $errors[] = 'Nama lokasi tersebut sudah digunakan.';
            } elseif ($formType === 'create_location') {
                $insert = $pdo->prepare(
                    'INSERT INTO parking_locations (name, capacity_car, capacity_motor) VALUES (?, ?, ?)'
                );
                $insert->execute([$name, $capacityCar, $capacityMotor]);
                $_SESSION['sukses'] = 'Lokasi parkir baru berhasil ditambahkan.';
            } else {
                $pdo->beginTransaction();
                $lockLocation = $pdo->prepare('SELECT id FROM parking_locations WHERE id = ? FOR UPDATE');
                $lockLocation->execute([$locationId]);
                if (!$lockLocation->fetch()) {
                    $pdo->rollBack();
                    $errors[] = 'Lokasi parkir tidak ditemukan.';
                } else {
                    $occupiedQuery = $pdo->prepare(
                        "SELECT
                            SUM(vehicle_type = 'Mobil') AS cars,
                            SUM(vehicle_type = 'Motor') AS motorcycles
                         FROM parking_reservations
                         WHERE location_id = ?
                           AND (status = 'parking' OR (status = 'reserved' AND expires_at > NOW()))"
                    );
                    $occupiedQuery->execute([$locationId]);
                    $occupied = $occupiedQuery->fetch();
                    if ($capacityCar < (int) ($occupied['cars'] ?? 0)
                        || $capacityMotor < (int) ($occupied['motorcycles'] ?? 0)) {
                        $errors[] = 'Kapasitas tidak boleh lebih kecil dari slot yang sudah direservasi atau sedang digunakan.';
                    } elseif ($active === 0 && ((int) ($occupied['cars'] ?? 0) > 0
                        || (int) ($occupied['motorcycles'] ?? 0) > 0)) {
                        $errors[] = 'Lokasi tidak dapat dinonaktifkan selama masih ada reservasi aktif atau kendaraan parkir.';
                    } else {
                        $adminCount = $pdo->prepare(
                            "SELECT COUNT(*) FROM users_admin WHERE location_id = ? AND role = 'faculty_admin' AND active = 1"
                        );
                        $adminCount->execute([$locationId]);
                        if ($active === 0 && (int) $adminCount->fetchColumn() > 0) {
                            $errors[] = 'Pindahkan atau nonaktifkan admin fakultas sebelum menonaktifkan lokasi.';
                        }
                    }
                }
                if ($errors) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                } else {
                    $update = $pdo->prepare(
                        'UPDATE parking_locations SET name = ?, capacity_car = ?, capacity_motor = ?, active = ? WHERE id = ?'
                    );
                    $update->execute([$name, $capacityCar, $capacityMotor, $active, $locationId]);
                    $pdo->commit();
                    $_SESSION['sukses'] = 'Data lokasi parkir berhasil diperbarui.';
                }
            }
        }
    } elseif ($formType === 'create_faculty_admin') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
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
        } else {
            $locationCheck = $pdo->prepare('SELECT id FROM parking_locations WHERE id = ? AND active = 1');
            $locationCheck->execute([$locationId]);
            if (!$locationCheck->fetch()) {
                $errors[] = 'Lokasi fakultas tidak aktif atau tidak ditemukan.';
            }
        }
        if (!$errors) {
            $exists = $pdo->prepare('SELECT id FROM users_admin WHERE username = ? LIMIT 1');
            $exists->execute([$username]);
            if ($exists->fetch()) {
                $errors[] = 'Username sudah digunakan.';
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO users_admin (username, nama, password, role, location_id, active)
                     VALUES (?, ?, ?, 'faculty_admin', ?, 1)"
                );
                $insert->execute([$username, $name, password_hash($password, PASSWORD_DEFAULT), $locationId]);
                $_SESSION['sukses'] = 'Akun Admin Parkir Fakultas berhasil dibuat.';
            }
        }
    } elseif ($formType === 'toggle_admin') {
        $adminId = filter_var($_POST['admin_id'] ?? null, FILTER_VALIDATE_INT);
        $active = filter_var($_POST['active'] ?? null, FILTER_VALIDATE_INT);
        if ($adminId === false || $adminId === null || !in_array($active, [0, 1], true)) {
            $errors[] = 'Perubahan status akun tidak valid.';
        } else {
            $toggle = $pdo->prepare(
                "UPDATE users_admin SET active = ?
                 WHERE id = ? AND role = 'faculty_admin'"
            );
            $toggle->execute([$active, $adminId]);
            if ($toggle->rowCount() !== 1) {
                $errors[] = 'Akun admin fakultas tidak ditemukan atau statusnya tidak berubah.';
            } else {
                $_SESSION['sukses'] = $active === 1 ? 'Akun admin diaktifkan.' : 'Akun admin dinonaktifkan.';
            }
        }
    } elseif ($formType === 'reassign_admin') {
        $adminId = filter_var($_POST['admin_id'] ?? null, FILTER_VALIDATE_INT);
        $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
        if ($adminId === false || $adminId === null
            || $locationId === false || $locationId === null) {
            $errors[] = 'Akun admin atau lokasi tugas tidak valid.';
        } else {
            $locationCheck = $pdo->prepare('SELECT id FROM parking_locations WHERE id = ? AND active = 1');
            $locationCheck->execute([$locationId]);
            if (!$locationCheck->fetch()) {
                $errors[] = 'Lokasi tugas harus aktif.';
            } else {
                $currentAssignment = $pdo->prepare(
                    "SELECT a.location_id,
                        (SELECT COUNT(*) FROM parking_reservations r
                         WHERE r.location_id = a.location_id
                           AND (r.status = 'parking' OR (r.status = 'reserved' AND r.expires_at > NOW()))) AS active_vehicles
                     FROM users_admin a
                     WHERE a.id = ? AND a.role = 'faculty_admin'"
                );
                $currentAssignment->execute([$adminId]);
                $assignment = $currentAssignment->fetch();
                if (!$assignment) {
                    $errors[] = 'Admin fakultas tidak ditemukan.';
                } elseif ((int) $assignment['location_id'] !== $locationId
                    && (int) $assignment['active_vehicles'] > 0) {
                    $errors[] = 'Admin tidak dapat dipindahkan selama lokasi tugasnya masih memiliki reservasi aktif atau kendaraan yang parkir.';
                }
            }
            if (!$errors) {
                $reassign = $pdo->prepare(
                    "UPDATE users_admin SET location_id = ?
                     WHERE id = ? AND role = 'faculty_admin'"
                );
                $reassign->execute([$locationId, $adminId]);
                if ($reassign->rowCount() !== 1) {
                    $errors[] = 'Admin fakultas tidak ditemukan atau lokasi tugasnya tidak berubah.';
                } else {
                    $_SESSION['sukses'] = 'Lokasi tugas admin fakultas berhasil diperbarui.';
                }
            }
        }
    } else {
        $errors[] = 'Jenis permintaan tidak dikenali.';
    }

    if ($errors) {
        $_SESSION['error'] = $errors;
    }
    header('Location: dashboard_manager.php');
    exit;
}

expireParkingReservations($pdo);
$locations = getParkingLocations($pdo, false);
$activeLocations = array_values(array_filter($locations, static fn(array $item): bool => (int) $item['active'] === 1));
$locationMetrics = [];
foreach ($activeLocations as $location) {
    $locationMetrics[] = [
        'location' => $location,
        'availability' => getParkingAvailability($pdo, (int) $location['id']),
    ];
}
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'reserved' AND expires_at > NOW()) AS reserved,
        SUM(status = 'parking') AS parking,
        SUM(status = 'completed') AS completed,
        SUM(CASE WHEN status = 'completed' THEN cost ELSE 0 END) AS revenue
     FROM parking_reservations"
)->fetch();
$summary = array_map(static fn($value): int => (int) ($value ?? 0), $summary);
$adminRows = $pdo->query(
    "SELECT a.id, a.username, a.nama, a.active, l.name AS location_name
     FROM users_admin a
     LEFT JOIN parking_locations l ON l.id = a.location_id
     WHERE a.role = 'faculty_admin'
     ORDER BY l.name, a.nama"
)->fetchAll();
$reportRows = $pdo->query(
    "SELECT r.plate, r.vehicle_type, r.user_name, r.status, r.created_at,
            r.started_at, r.ended_at, r.duration_hours, r.cost, l.name AS location_name
     FROM parking_reservations r
     JOIN parking_locations l ON l.id = r.location_id
     ORDER BY r.created_at DESC
     LIMIT 100"
)->fetchAll();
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
    <title>Manager Parkir | PARKIRKU UP</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" type="image/png" href="../assets/images/Logo UP.png">
</head>
<body style="background:#f8fafc;">
<header class="navbar-wrapper">
    <div class="navbar-container">
        <a href="../index.php" class="brand-link">
            <img src="../assets/images/Navbar.png" alt="Universitas Pancasila" class="brand-navbar-img">
            <div class="brand-divider"></div>
            <div class="brand-text-block">
                <span class="brand-text-top">MANAJEMEN PARKIR</span>
                <span class="brand-text-main">UNIVERSITAS PANCASILA</span>
            </div>
        </a>
        <div style="display:flex;align-items:center;gap:12px;">
            <span class="role-badge-pill"><?= e($admin['nama']) ?></span>
            <a href="../auth/logout.php?role=manager" class="btn btn-danger">Logout</a>
        </div>
    </div>
</header>

<main class="container-boxed" style="padding:32px 24px;">
    <?php if ($pesanSukses !== ''): ?><div class="alert-box success" role="status"><?= e($pesanSukses) ?></div><?php endif; ?>
    <?php if ($pesanError): ?>
        <div class="alert-box danger" role="alert"><?php foreach ($pesanError as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <section class="portal-top-bar" style="border-bottom:0;">
        <div class="portal-top-title">
            <h1 style="font-size:26px;font-weight:800;color:var(--up-blue);">Dashboard Manager Parkir</h1>
            <p>Pemantauan terpusat seluruh fakultas, kapasitas, reservasi, dan petugas.</p>
        </div>
        <a href="laporan.php?role=manager" class="btn btn-primary">Buka Laporan Lengkap</a>
    </section>

    <section class="stats-grid">
        <div class="stat-item primary"><p>Total reservasi</p><h3><?= $summary['total'] ?></h3></div>
        <div class="stat-item"><p>Menunggu validasi</p><h3><?= $summary['reserved'] ?></h3></div>
        <div class="stat-item success"><p>Sedang parkir</p><h3><?= $summary['parking'] ?></h3></div>
        <div class="stat-item"><p>Pendapatan selesai</p><h3><?= formatRupiah($summary['revenue']) ?></h3></div>
    </section>

    <section class="panel-box">
        <h2 class="panel-title">Kapasitas Seluruh Fakultas</h2>
        <div class="capacity-grid">
            <?php foreach ($locationMetrics as $row): ?>
                <?php $location = $row['location']; $slots = $row['availability']; ?>
                <article class="capacity-card">
                    <div class="capacity-header"><h4><?= e($location['name']) ?></h4></div>
                    <div class="capacity-details">
                        <span>Mobil: <?= $slots['Mobil']['tersedia'] ?> / <?= $slots['Mobil']['kapasitas'] ?> tersedia</span>
                        <span>Motor: <?= $slots['Motor']['tersedia'] ?> / <?= $slots['Motor']['kapasitas'] ?> tersedia</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel-box">
        <h2 class="panel-title">Kelola Lokasi Parkir</h2>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Nama Lokasi</th><th>Kapasitas Mobil</th><th>Kapasitas Motor</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($locations as $location): ?>
                    <tr>
                        <td>
                            <form id="update-location-<?= (int) $location['id'] ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="update_location">
                            <input type="hidden" name="location_id" value="<?= (int) $location['id'] ?>">
                            </form>
                            <input form="update-location-<?= (int) $location['id'] ?>" name="name" value="<?= e($location['name']) ?>" required maxlength="120">
                        </td>
                        <td><input form="update-location-<?= (int) $location['id'] ?>" name="capacity_car" type="number" min="0" max="5000" value="<?= (int) $location['capacity_car'] ?>" required></td>
                        <td><input form="update-location-<?= (int) $location['id'] ?>" name="capacity_motor" type="number" min="0" max="5000" value="<?= (int) $location['capacity_motor'] ?>" required></td>
                        <td>
                            <select form="update-location-<?= (int) $location['id'] ?>" name="active">
                                <option value="1" <?= (int) $location['active'] === 1 ? 'selected' : '' ?>>Aktif</option>
                                <option value="0" <?= (int) $location['active'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </td>
                        <td><button form="update-location-<?= (int) $location['id'] ?>" class="btn btn-outline" type="submit">Simpan</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form method="post" class="form-grid" style="margin-top:20px;">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_type" value="create_location">
            <div class="form-group"><label for="new-location">Nama lokasi baru</label><input id="new-location" name="name" maxlength="120" required></div>
            <div class="form-group"><label for="new-cars">Kapasitas mobil</label><input id="new-cars" name="capacity_car" type="number" min="0" max="5000" required></div>
            <div class="form-group"><label for="new-motorcycles">Kapasitas motor</label><input id="new-motorcycles" name="capacity_motor" type="number" min="0" max="5000" required></div>
            <button type="submit" class="btn btn-primary">Tambah Lokasi</button>
        </form>
    </section>

    <section class="panel-box">
        <h2 class="panel-title">Kelola Admin Parkir Fakultas</h2>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_type" value="create_faculty_admin">
            <div class="form-group"><label for="admin-name">Nama petugas</label><input id="admin-name" name="name" maxlength="150" required></div>
            <div class="form-group"><label for="admin-username">Username</label><input id="admin-username" name="username" minlength="3" maxlength="50" required></div>
            <div class="form-group"><label for="admin-password">Password awal</label><input id="admin-password" name="password" type="password" minlength="8" required></div>
            <div class="form-group">
                <label for="admin-location">Lokasi tugas</label>
                <select id="admin-location" name="location_id" required>
                    <option value="">Pilih fakultas</option>
                    <?php foreach ($activeLocations as $location): ?>
                        <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Buat Akun Admin</button>
        </form>
        <div class="table-responsive" style="margin-top:20px;">
            <table>
                <thead><tr><th>Nama</th><th>Username</th><th>Fakultas</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($adminRows as $admin): ?>
                    <tr>
                        <td><?= e($admin['nama']) ?></td>
                        <td><?= e($admin['username']) ?></td>
                        <td>
                            <form method="post" class="inline-admin-assignment">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="form_type" value="reassign_admin">
                                <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                <select name="location_id" required>
                                    <?php foreach ($activeLocations as $location): ?>
                                        <option value="<?= (int) $location['id'] ?>" <?= $admin['location_name'] === $location['name'] ? 'selected' : '' ?>>
                                            <?= e($location['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline" type="submit">Pindahkan</button>
                            </form>
                        </td>
                        <td><?= (int) $admin['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="form_type" value="toggle_admin">
                                <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                <input type="hidden" name="active" value="<?= (int) $admin['active'] === 1 ? 0 : 1 ?>">
                                <button class="btn <?= (int) $admin['active'] === 1 ? 'btn-danger' : 'btn-outline' ?>" type="submit">
                                    <?= (int) $admin['active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-box">
        <h2 class="panel-title">Laporan Gabungan Terbaru</h2>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Waktu Reservasi</th><th>Lokasi</th><th>Pengguna</th><th>Plat</th><th>Tipe</th><th>Status</th><th>Durasi</th><th>Biaya</th></tr></thead>
                <tbody>
                <?php if (!$reportRows): ?>
                    <tr><td colspan="8" style="text-align:center;">Belum ada aktivitas parkir.</td></tr>
                <?php else: foreach ($reportRows as $row): ?>
                    <?php
                    $reportStatusLabels = [
                        'reserved' => 'Menunggu validasi',
                        'parking' => 'Sedang parkir',
                        'completed' => 'Selesai',
                        'expired' => 'Kedaluwarsa',
                        'cancelled' => 'Dibatalkan',
                    ];
                    ?>
                    <tr>
                        <td><?= e($row['created_at']) ?></td>
                        <td><?= e($row['location_name']) ?></td>
                        <td><?= e($row['user_name']) ?></td>
                        <td><?= e($row['plate']) ?></td>
                        <td><?= e($row['vehicle_type']) ?></td>
                        <td><?= e($reportStatusLabels[$row['status']] ?? $row['status']) ?></td>
                        <td><?= $row['duration_hours'] === null ? '—' : formatDurasi((int) $row['duration_hours']) ?></td>
                        <td><?= formatRupiah((int) $row['cost']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<footer class="site-footer"><div class="footer-bottom">PARKIRKU &copy; <?= date('Y') ?> Universitas Pancasila</div></footer>
</body>
</html>
