<?php
// Dashboard Civitas - tampilan asli dari proyek PARKIRKU, disesuaikan untuk CodeIgniter 4.
$role = 'civitas';
$user = session()->get('user_data') ?? [];
$config = ['title' => 'Dashboard Civitas', 'identifierLabel' => 'NIM / NIP', 'identifier' => $user['npm'] ?? '—'];
$name = $user['nama'] ?? 'Member Civitas';
$plate = $user['plat'] ?? '—';
$vehicleType = $user['tipe'] ?? '—';
$memberPeriod = $user['berlaku'] ?? '—';
$memberId = $config['identifier'];
$barcodeValue = 'UP-PASS-' . strtoupper(substr(hash('sha256', $role . ':' . $memberId . ':' . $plate), 0, 8));
$memberType = 'Civitas · ' . ($user['peran'] ?? 'Mahasiswa');
$profileMeta = $user['fakultas'] ?? 'Universitas Pancasila';
$passDetails = [ ['Nama Pemilik:', $name], ['NPM / NIP:', $memberId], ['Fakultas / Unit:', $user['fakultas'] ?? 'Tidak berlaku'], ['Jenjang Pendidikan:', ($user['jenjang'] ?? '') ?: 'Tidak berlaku'], ['Program Studi:', ($user['program_studi'] ?? '') ?: 'Tidak berlaku'], ['Kategori:', $user['peran'] ?? 'Civitas'], ['Nomor Polisi (Plat):', $plate], ['Jenis Kendaraan:', $vehicleType] ];
$initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 2));
$profilePhoto = $user['foto_profil'] ?? '';
$name = $user['nama'] ?? ($role === 'mitra' ? 'Mitra Kampus' : 'Member Civitas');
$plate = $user['plat'] ?? '—';
$vehicleType = $user['tipe'] ?? '—';
$memberPeriod = $user['berlaku'] ?? '—';
$memberId = $config['identifier'];
$barcodeValue = 'UP-PASS-' . strtoupper(substr(
    hash('sha256', $role . ':' . $memberId . ':' . $plate),
    0,
    8
));
$memberType = $role === 'civitas'
    ? 'Civitas · ' . ($user['peran'] ?? 'Mahasiswa')
    : 'Mitra Kampus';
$profileMeta = $role === 'civitas'
    ? ($user['fakultas'] ?? 'Universitas Pancasila')
    : 'PIC: ' . ($user['pic'] ?? '—');
$passDetails = $role === 'civitas'
    ? [
        ['Nama Pemilik:', $name],
        ['NPM / NIP:', $memberId],
        ['Fakultas / Unit:', $user['fakultas'] ?? 'Tidak berlaku'],
        ['Jenjang Pendidikan:', ($user['jenjang'] ?? '') ?: 'Tidak berlaku'],
        ['Program Studi:', ($user['program_studi'] ?? '') ?: 'Tidak berlaku'],
        ['Kategori:', $user['peran'] ?? 'Civitas'],
        ['Nomor Polisi (Plat):', $plate],
        ['Jenis Kendaraan:', $vehicleType],
    ]
    : [
        ['Nama Badan Usaha:', $name],
        ['ID Kemitraan:', $memberId],
        ['Penanggung Jawab (PIC):', $user['pic'] ?? '—'],
        ['Paket Langganan:', $memberPeriod],
        ['Nomor Polisi (Plat):', $plate],
        ['Kendaraan Operasional:', $vehicleType],
    ];
$initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 2));
$profilePhoto = $user['foto_profil'] ?? '';
$pesanSukses = session()->getFlashdata('sukses') ?? '';
$hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$tanggalHariIni = $hari[(int) date('N') - 1] . ', ' . date('d') . ' ' . $bulan[(int) date('n')] . ' ' . date('Y');

$history = array_values(array_filter(
    session()->get('kendaraan') ?? [],
    static fn(array $vehicle): bool => ($vehicle['plat'] ?? '') === $plate
));
usort($history, static fn(array $left, array $right): int =>
    strcmp($right['masuk'] ?? '', $left['masuk'] ?? '')
);
$history = array_slice($riwayatParkir ?? [], 0, 5);

if (!function_exists('formatRupiah')) {
 function formatRupiah(int $amount): string { return 'Rp ' . number_format($amount, 0, ',', '.'); }
}
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function renderCode39(string $value): string
{
    $patterns = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
        '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
        '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw',
        'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn',
        'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww',
        'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
        'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw',
        'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
        '-' => 'nwnnnnwnw', '*' => 'nwnnwnwnn',
    ];
    $encoded = '*' . strtoupper($value) . '*';
    $narrowWidth = 2;
    $wideWidth = 5;
    $characterGap = 2;
    $quietZone = 12;
    $x = $quietZone;
    $bars = [];

    foreach (str_split($encoded) as $characterIndex => $character) {
        if (!isset($patterns[$character])) {
            throw new InvalidArgumentException('Karakter barcode Code 39 tidak didukung.');
        }

        foreach (str_split($patterns[$character]) as $elementIndex => $element) {
            $width = $element === 'w' ? $wideWidth : $narrowWidth;
            if ($elementIndex % 2 === 0) {
                $bars[] = '<rect x="' . $x . '" y="0" width="' . $width . '" height="48"/>';
            }
            $x += $width;
        }

        if ($characterIndex < strlen($encoded) - 1) {
            $x += $characterGap;
        }
    }

    $width = $x + $quietZone;
    return '<svg viewBox="0 0 ' . $width . ' 48" role="img" aria-label="Barcode Code 39 ' . e($value) . '"'
        . ' preserveAspectRatio="none"><rect width="' . $width . '" height="48" fill="#fff"/>'
        . '<g fill="#172d4b">' . implode('', $bars) . '</g></svg>';
}

$pesanError = session()->getFlashdata('error') ?? [];
if (!is_array($pesanError)) { $pesanError = [$pesanError]; }
$openProfile = false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($config['title']) ?> | PARKIRKU UP</title>
    <!-- Bootstrap 5.3.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- CSS PARKIRKU -->
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/member-dashboard.css') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/Logo UP.png') ?>">
</head>
<body class="member-dashboard">
<div class="dashboard-shell">
    <aside class="dashboard-sidebar" aria-label="Navigasi dashboard">
        <a class="sidebar-brand" href="<?= base_url('civitas/dashboard') ?>" aria-label="PARKIRKU UP, dashboard">
            <span class="sidebar-brand-mark">P</span>
            <span><strong>PARKIRKU</strong><small>UNIVERSITAS PANCASILA</small></span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="sidebar-nav">
            <a class="sidebar-link is-active" href="#dashboard"><span>⌂</span>Dasbor</a>
            <a class="sidebar-link" href="#digital-card"><span>▣</span>Kartu Parkir Digital</a>
            <a class="sidebar-link" href="#parking-history"><span>◷</span>Riwayat Parkir</a>
            <a class="sidebar-link" href="#vehicles"><span>▱</span>Daftar Kendaraan</a>
            <a class="sidebar-link" href="#payment-history"><span>◈</span>Pembayaran &amp; Saldo</a>
            <a class="sidebar-link" href="#application"><span>＋</span>Pengajuan Member</a>
            <a class="sidebar-link" href="#help"><span>?</span>Bantuan</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-label">TAUTAN CEPAT</div>
            <a class="sidebar-link" href="<?= base_url() ?>"><span>↗</span>Website PARKIRKU</a>
            <a class="sidebar-link" href="mailto:parkir@univpancasila.ac.id"><span>✉</span>Hubungi Bantuan</a>
            <div class="sidebar-socials" aria-label="Media sosial">
                <a href="https://www.instagram.com/universitas_pancasila/" aria-label="Instagram Universitas Pancasila">ig</a>
                <a href="https://www.facebook.com/UniversitasPancasila/" aria-label="Facebook Universitas Pancasila">f</a>
                <a href="https://www.youtube.com/" aria-label="YouTube">▶</a>
            </div>
            <div class="sidebar-copyright">© <?= date('Y') ?> PARKIRKU UP</div>
        </div>
    </aside>

    <main class="dashboard-main" id="dashboard">
        <header class="dashboard-topbar">
            <div class="topbar-heading">
                <span class="topbar-eyebrow">PORTAL MEMBER PARKIR</span>
                <h1>Dasbor</h1>
            </div>
            <div class="topbar-actions">
                <span class="topbar-date"><?= e($tanggalHariIni) ?></span>
                <a class="topbar-profile" href="#profile" aria-label="Profil <?= e($name) ?>">
                    <?php if ($profilePhoto !== ''): ?>
                        <img class="avatar avatar-small avatar-photo" src="<?= base_url($profilePhoto) ?>" alt="">
                    <?php else: ?>
                        <span class="avatar avatar-small"><?= e($initials ?: 'UP') ?></span>
                    <?php endif; ?>
                    <span class="topbar-profile-name"><?= e($name) ?></span>
                </a>
                <a class="logout-link" href="<?= site_url('civitas/logout') ?>">Keluar</a>
            </div>
        </header>

        <?php if ($pesanSukses !== ''): ?>
            <div class="dashboard-alert success" role="status"><?= e($pesanSukses) ?></div>
        <?php endif; ?>
        <?php if ($pesanError): ?>
            <div class="dashboard-alert danger" role="alert">
                <?php foreach ($pesanError as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="member-banner" id="profile" aria-label="Profil member">
            <div class="member-banner-pattern" aria-hidden="true"></div>
            <div class="member-profile">
                <?php if ($profilePhoto !== ''): ?>
                    <img class="avatar avatar-large avatar-photo" src="<?= base_url($profilePhoto) ?>" alt="Foto profil <?= e($name) ?>">
                <?php else: ?>
                    <div class="avatar avatar-large"><?= e($initials ?: 'UP') ?></div>
                <?php endif; ?>
                <div class="member-profile-info">
                    <div class="member-name-row">
                        <h2><?= e($name) ?></h2>
                        <span class="status-pill"><i></i>Member Aktif</span>
                    </div>
                    <p class="member-affiliation"><?= e($profileMeta) ?></p>
                    <div class="member-meta">
                        <span>✉ <?= e($user['email'] ?? 'Email belum terdaftar') ?></span>
                        <span><?= e($config['identifierLabel']) ?>: <?= e($memberId) ?></span>
                    </div>
                </div>
            </div>
            <div class="member-banner-actions">
                <button class="profile-edit-cta" type="button" data-open-profile>
                    <span aria-hidden="true">✎</span>Edit Profil
                </button>
                <button class="qr-cta" id="digital-card" type="button" data-open-qr>
                    <span class="qr-cta-icon">▦</span>
                    <span><strong>Kartu Parkir Digital</strong><small>Tampilkan QR Code</small></span>
                    <span class="qr-cta-arrow">→</span>
                </button>
            </div>
        </section>

        <section class="metric-grid" aria-label="Ringkasan member">
            <article class="metric-card metric-blue">
                <div class="metric-icon">♙</div>
                <div><span class="metric-label">Tipe Member</span><strong class="metric-value"><?= e($memberType) ?></strong></div>
            </article>
            <article class="metric-card metric-purple">
                <div class="metric-icon">▱</div>
                <div><span class="metric-label">Plat Nomor Utama</span><strong class="metric-value"><?= e($plate) ?></strong><small><?= e($vehicleType) ?></small></div>
            </article>
            <article class="metric-card metric-green">
                <div class="metric-icon">◷</div>
                <div><span class="metric-label">Masa Aktif Member</span><strong class="metric-value"><?= e($memberPeriod) ?></strong><small>Status aktif</small></div>
            </article>
            <article class="metric-card metric-orange" id="balance">
                <div class="metric-icon">◈</div>
                <div><span class="metric-label">Saldo E-Parking</span><strong class="metric-value">Rp 0</strong><small>Saldo E-Parking saat ini</small></div>
            </article>
            <?php $totalKendaraan = 1 + count($kendaraanTambahan ?? []); ?>
<article class="metric-card metric-cyan">
    <div class="metric-icon">▣</div>
    <div>
        <span class="metric-label">Kendaraan Terdaftar</span>
        <strong class="metric-value"><?= $totalKendaraan ?> Kendaraan</strong>
        <small><?= e($plate) ?></small>
    </div>
</article>
        </section>

        <div class="dashboard-content-grid">
           <section class="dashboard-panel" id="vehicles">
    <div class="panel-heading">
        <div>
            <span class="panel-kicker">KENDARAAN MEMBER</span>
            <h2>Daftar Kendaraan Saya</h2>
        </div>
        <span class="status-pill">
            <?= $totalKendaraan ?> Kendaraan
        </span>
    </div>

    <!-- Kendaraan Utama -->
    <div class="location-card">
        <div class="location-icon">🚗</div>
        <div class="location-details">
            <strong><?= e($plate) ?></strong>
            <span><?= e($vehicleType) ?> · Kendaraan utama</span>
        </div>
        <span class="status-pill">Terdaftar</span>
    </div>

    <!-- Kendaraan Tambahan yang Disetujui -->
    <?php foreach ($kendaraanTambahan as $kendaraan): ?>
        <div class="location-card">
            <div class="location-icon">🚗</div>
            <div class="location-details">
                <strong><?= e($kendaraan['plat']) ?></strong>
                <span><?= e($kendaraan['tipe']) ?> · Kendaraan tambahan</span>
            </div>
            <span class="status-pill">Terdaftar</span>
        </div>
    <?php endforeach; ?>
</section>
            <section class="dashboard-panel history-panel" id="parking-history" aria-labelledby="history-title">
                <div class="panel-heading">
                    <div>
                        <span class="panel-kicker">AKTIVITAS TERKINI</span>
                        <h2 id="history-title">Riwayat Parkir Terbaru</h2>
                    </div>
                    <a class="panel-action" href="#parking-history">Lihat semua <span>→</span></a>
                </div>
                <div class="table-responsive table-wrap">
                    <table class="table table-hover align-middle history-table mb-0">
                        <thead><tr><th>Tanggal / Waktu</th><th>Lokasi Parkir</th><th>Plat Nomor</th><th>Durasi</th><th>Tarif</th><th>Status</th></tr></thead>
                        <tbody>
                       <?php if (!empty($history)): ?>

    <?php foreach ($history as $entry): ?>
        <tr>
            <td>
                <?= esc(date('d/m/Y H:i', strtotime($entry['waktu_masuk']))) ?>
            </td>

            <td>Area kampus</td>

            <td>
                <strong><?= esc($entry['plat']) ?></strong>
            </td>

            <td>
                <?= $entry['durasi_jam'] !== null
                    ? esc($entry['durasi_jam']) . ' jam'
                    : 'Sedang parkir' ?>
            </td>

            <td>
                <?= esc(formatRupiah((int) $entry['biaya'])) ?>
            </td>

            <td>
                <span class="history-status <?= $entry['status'] === 'Keluar' ? 'status-out' : 'status-in' ?>">
                    <?= esc($entry['status']) ?>
                </span>
            </td>
        </tr>
    <?php endforeach; ?>

<?php else: ?>

    <tr>
        <td colspan="6" class="empty-history">
            <span>◷</span>
            <strong>Belum ada riwayat parkir</strong>
            <small>Transaksi kendaraan Anda akan muncul di sini.</small>
        </td>
    </tr>

<?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>


        <section class="dashboard-panel" id="payment-history">
            <div class="panel-heading">
                <div>
                    <span class="panel-kicker">TRANSAKSI PARKIR</span>
                    <h2>Riwayat Biaya Parkir</h2>
                </div>
            </div>

            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Tanggal Keluar</th>
                            <th>Plat Nomor</th>
                            <th>Biaya Parkir</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $biayaParkir = array_values(array_filter(
                            $history,
                            static fn($entry) => ($entry['status'] ?? '') === 'Keluar'
                        ));
                        ?>

                        <?php if (!empty($biayaParkir)): ?>
                            <?php foreach ($biayaParkir as $entry): ?>
                                <tr>
                                    <td>
                                        <?= esc(date(
                                            'd/m/Y H:i',
                                            strtotime($entry['waktu_keluar'] ?? $entry['waktu_masuk'])
                                        )) ?>
                                    </td>
                                    <td><strong><?= esc($entry['plat']) ?></strong></td>
                                    <td><?= esc(formatRupiah((int) $entry['biaya'])) ?></td>
                                    <td>
                                        <span class="history-status status-out">
                                            Parkir Selesai
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="empty-history">
                                    <strong>Belum ada riwayat biaya parkir</strong>
                                    <small>Biaya akan muncul setelah kendaraan selesai parkir.</small>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

      

<section class="dashboard-panel quick-panel" id="application">
    <div class="quick-panel-copy">
        <span class="panel-kicker">LAYANAN MEMBER</span>
        <h2>Pengajuan Kendaraan Baru</h2>
        <p>Ajukan penambahan kendaraan untuk akun Civitas Anda. Pengajuan akan diperiksa oleh Admin.</p>

        <form class="application-form"
              action="<?= site_url('pengajuan-kendaraan/simpan') ?>"
              method="post">
            <?= csrf_field() ?>

            <div class="application-field">
                <label for="plat-pengajuan">Nomor Polisi</label>
                <input type="text"
                       id="plat-pengajuan"
                       name="plat"
                       placeholder="Contoh: B 1234 UP"
                       maxlength="20"
                       required>
            </div>

            <div class="application-field">
                <label for="tipe-pengajuan">Jenis Kendaraan</label>
                <select id="tipe-pengajuan" name="tipe" required>
                    <option value="">Pilih kendaraan</option>
                    <option value="Mobil">Mobil</option>
                    <option value="Motor">Motor</option>
                </select>
            </div>

            <button class="quick-action primary application-submit"
                    type="submit">
                Kirim Pengajuan
            </button>
        </form>
        
<?php if (!empty($pengajuanSaya)): ?>
    <div class="application-status-list">
        <h3>Status Pengajuan Saya</h3>

        <?php foreach ($pengajuanSaya as $pengajuan): ?>
            <div class="location-card">

                <div class="location-details">
                    <strong><?= e($pengajuan['plat']) ?></strong>
                    <span><?= e($pengajuan['tipe']) ?></span>
                </div>

                <div class="application-status-right">

                    <?php if (!empty($pengajuan['catatan_admin'])): ?>
                        <small>
                            Catatan Admin:
                            <?= e($pengajuan['catatan_admin']) ?>
                        </small>
                    <?php endif; ?>

                    <?php if ($pengajuan['status'] === 'Menunggu'): ?>
                        <span class="application-status-badge pending">
                            Menunggu
                        </span>
                    <?php elseif ($pengajuan['status'] === 'Disetujui'): ?>
                        <span class="application-status-badge approved">
                            Disetujui
                        </span>
                    <?php else: ?>
                        <span class="application-status-badge rejected">
                            Ditolak
                        </span>
                    <?php endif; ?>

                </div>
            </div>
        <?php endforeach; ?>

    </div>
<?php endif; ?>

    </div>

    <div class="quick-panel-actions" id="help">
        <a class="quick-action secondary"
           href="mailto:parkir@univpancasila.ac.id">
            Hubungi Bantuan
        </a>
        <button class="quick-action primary"
                type="button"
                data-open-qr>
            Kartu Digital <span>→</span>
        </button>
    </div>
</section>

        <footer class="dashboard-footer">© <?= date('Y') ?> PARKIRKU · Universitas Pancasila</footer>
    </main>
</div>

<dialog class="profile-dialog" aria-labelledby="profile-dialog-title">
    <button class="qr-dialog-close" type="button" aria-label="Tutup" data-close-profile>×</button>
    <div class="profile-dialog-heading">
        <span class="qr-dialog-kicker">PARKIRKU · PENGATURAN AKUN</span>
        <h2 id="profile-dialog-title">Edit Profil</h2>
        <p>Perbarui informasi kontak dan foto profil Anda.</p>
    </div>
   
<form class="profile-edit-form"
      action="<?= site_url('civitas/profile') ?>"
      method="post"
      enctype="multipart/form-data">

    <?= csrf_field() ?>

    <div class="profile-photo-field">
        <?php if ($profilePhoto !== ''): ?>
            <img class="avatar profile-photo-preview avatar-photo"
                 src="<?= base_url($profilePhoto) ?>" alt="">
        <?php else: ?>
            <span class="avatar profile-photo-preview">
                <?= esc($initials ?: 'UP') ?>
            </span>
        <?php endif; ?>

        <label>
            Foto Profil
            <input type="file"
                   name="profile_photo"
                   accept="image/jpeg,image/png,image/webp">
        </label>
    </div>

    <label class="profile-form-field">
        Nama Lengkap
        <input type="text"
               name="profile_name"
               maxlength="150"
               value="<?= esc($name) ?>"
               required>
    </label>

    <label class="profile-form-field">
        Email
        <input type="email"
               name="profile_email"
               maxlength="254"
               value="<?= esc($user['email'] ?? '') ?>"
               required>
    </label>

    <div class="profile-form-actions">
        <button class="profile-cancel-button"
                type="button"
                data-close-profile>
            Batal
        </button>

        <button class="profile-save-button" type="submit">
            Simpan Perubahan
        </button>
    </div>
</form>

</dialog>

<dialog class="qr-dialog" aria-labelledby="qr-title">
    <button class="qr-dialog-close" type="button" aria-label="Tutup" data-close-qr>×</button>
    <div class="pass-dialog-heading">
        <span class="qr-dialog-kicker">PARKIRKU · MEMBER PASS</span>
        <h2 id="qr-title">Kartu Parkir Digital</h2>
        <p class="qr-dialog-description">Tunjukkan kartu member ini kepada petugas parkir.</p>
    </div>
    <article class="parking-pass-card">
        <header class="pass-card-header">
            <div class="pass-card-brand">
                <img src="<?= base_url('assets/images/Logo UP.png') ?>" alt="Logo Universitas Pancasila">
                <div>
                    <span><?= $role === 'civitas' ? 'E-PARKING PASS MAHASISWA & DOSEN' : 'E-PARKING PASS MITRA KAMPUS' ?></span>
                    <strong>UNIVERSITAS PANCASILA</strong>
                </div>
            </div>
            <span class="pass-card-status"><i>★</i> MEMBER AKTIF</span>
        </header>
        <div class="pass-card-content">
            <div class="pass-card-details">
                <?php foreach ($passDetails as [$label, $value]): ?>
                    <div class="pass-card-field">
                        <span><?= e($label) ?></span>
                        <strong class="<?= $label === 'Nomor Polisi (Plat):' ? 'pass-card-plate' : '' ?>"><?= e($value) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="pass-card-barcode-panel">
                <span class="pass-barcode-caption">SENSOR BARCODE RFID GATE</span>
                <div class="pass-barcode"><?= renderCode39($barcodeValue) ?></div>
                <code><?= e($barcodeValue) ?></code>
            </div>
        </div>
        <footer class="pass-card-footer">
            <span>Masa Berlaku: <?= e($memberPeriod) ?> · Akses: Seluruh Gerbang &amp; Shelter Parkir UP</span>
            <strong><?= $role === 'civitas' ? 'BEBAS BIAYA PARKIR' : 'KONTRAK AKTIF' ?></strong>
        </footer>
    </article>
    <div class="pass-dialog-actions">
        <span>Barcode diperbarui otomatis dari ID member dan plat kendaraan.</span>
        <button class="pass-print-button" type="button" onclick="window.print()">▣ Cetak Kartu</button>
    </div>
</dialog>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileDialog = document.querySelector('.profile-dialog');
    const qrDialog = document.querySelector('.qr-dialog');

    // Buka Edit Profil
    document.querySelectorAll('[data-open-profile]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (profileDialog) {
                profileDialog.showModal();
            }
        });
    });

    // Tutup Edit Profil
    document.querySelectorAll('[data-close-profile]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (profileDialog) {
                profileDialog.close();
            }
        });
    });

    // Buka Kartu Digital
    document.querySelectorAll('[data-open-qr]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (qrDialog) {
                qrDialog.showModal();
            }
        });
    });

    // Tutup Kartu Digital
    document.querySelectorAll('[data-close-qr]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (qrDialog) {
                qrDialog.close();
            }
        });
    });
});
</script>

</body>
</html>
