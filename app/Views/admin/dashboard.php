<?php
$user = $user ?? [];
$statistik = $statistik ?? [];
$kapasitas = $kapasitas ?? [];
$kendaraan = $kendaraan ?? [];
$pengajuan = $pengajuan ?? [];

$rupiah = fn($angka) => 'Rp ' . number_format((int) $angka, 0, ',', '.');
$tanggal = fn($waktu) => $waktu ? date('d/m/Y', strtotime($waktu)) : '-';
$jam = fn($waktu) => $waktu ? date('H:i:s', strtotime($waktu)) : '-';
$sukses = session()->getFlashdata('sukses');
$error = session()->getFlashdata('error');
$namaAdmin = $user['nama'] ?? 'Administrator';
$inisialAdmin = strtoupper(substr(trim($namaAdmin), 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | PARKIRKU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/member-dashboard.css') ?>">
    <style>
        .admin-dashboard .admin-alert{margin:14px 0;padding:12px 15px;border:1px solid transparent;border-radius:10px;font-size:12px}
        .admin-dashboard .admin-alert.success{border-color:#bce8ce;background:#effaf3;color:#167443}
        .admin-dashboard .admin-alert.danger{border-color:#f4cccc;background:#fff3f3;color:#a23232}
        .admin-dashboard .admin-banner-subtitle{margin:7px 0 0;color:rgba(255,255,255,.82);font-size:12px}
        .admin-dashboard .admin-banner-meta{display:flex;flex-wrap:wrap;gap:9px 18px;margin-top:13px;color:rgba(255,255,255,.82);font-size:11px}
        .admin-dashboard .admin-banner-actions{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:9px}
        .admin-dashboard .admin-edit-cta{min-height:38px;padding:0 14px;border:1px solid rgba(255,255,255,.55);border-radius:9px;background:rgba(255,255,255,.12);color:#fff;font-size:11px;font-weight:700;cursor:pointer}
        .admin-dashboard .admin-role-pill{display:inline-flex;align-items:center;gap:7px;padding:6px 11px;border-radius:20px;background:rgba(255,255,255,.15);color:#fff;font-size:10px;font-weight:700}
        .admin-dashboard .admin-role-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:#7de0a5}
        .admin-dashboard .metric-card .metric-icon{display:grid;width:38px;height:38px;place-items:center;border-radius:11px;background:#edf4ff;color:#245b9b;font-size:18px}
        .admin-dashboard .metric-card .metric-label{margin:12px 0 5px;color:#77869a;font-size:11px}
        .admin-dashboard .metric-card .metric-value{color:#263b55;font-size:23px;font-weight:800;line-height:1.25}
        .admin-dashboard .metric-card .metric-value.green{color:#16834c}
        .admin-dashboard .metric-card .metric-value.red{color:#cf4651}
        .admin-dashboard .admin-panel{margin-bottom:20px;padding:25px}
        .admin-dashboard .admin-section-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:15px;margin-bottom:18px}
        .admin-dashboard .admin-section-heading h2{margin:0;color:#263b55;font-size:18px;font-weight:800}
        .admin-dashboard .admin-section-heading p{margin:6px 0 0;color:#77869a;font-size:11px}
        .admin-dashboard .admin-capacity-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px}
        .admin-dashboard .admin-capacity-head,.admin-dashboard .admin-capacity-foot{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
        .admin-dashboard .admin-capacity-head{margin-bottom:9px;color:#40536d;font-size:12px;font-weight:700}
        .admin-dashboard .admin-capacity-head strong{color:#245b9b}
        .admin-dashboard .admin-progress{height:9px;overflow:hidden;border-radius:20px;background:#edf1f6}
        .admin-dashboard .admin-progress span{display:block;height:100%;border-radius:20px;background:#3478c5}
        .admin-dashboard .admin-progress span.motor{background:#e8b93f}
        .admin-dashboard .admin-capacity-foot{margin-top:8px;color:#8591a1;font-size:10px}
        .admin-dashboard .admin-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}
        .admin-dashboard .admin-form-field{display:grid;gap:7px;color:#43536a;font-size:11px;font-weight:700}
        .admin-dashboard .admin-form-field input,.admin-dashboard .admin-form-field select{width:100%;min-height:42px;padding:9px 12px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#263b55;font:inherit;font-size:12px}
        .admin-dashboard .admin-form-field input:focus,.admin-dashboard .admin-form-field select:focus{outline:none;border-color:#6c94c8;box-shadow:0 0 0 3px rgba(53,111,183,.10)}
        .admin-dashboard .admin-primary-button{display:inline-flex;min-height:39px;align-items:center;justify-content:center;padding:0 15px;border:1px solid #245b9b;border-radius:9px;background:#245b9b;color:#fff;font-size:11px;font-weight:700;cursor:pointer}
        .admin-dashboard .admin-table-wrap{width:100%;overflow-x:auto;border:1px solid #e8edf4;border-radius:11px}
        .admin-dashboard .admin-table{width:100%;min-width:940px;border-collapse:collapse;font-size:11px}
        .admin-dashboard .admin-table th{padding:13px 12px;background:#f4f7fb;color:#52647c;text-align:left;white-space:nowrap;font-weight:700}
        .admin-dashboard .admin-table td{padding:13px 12px;border-top:1px solid #edf1f6;color:#40536d;white-space:nowrap;vertical-align:middle}
        .admin-dashboard .admin-table tbody tr:hover{background:#fafcff}
        .admin-dashboard .admin-table .empty-cell{padding:28px 14px;text-align:center;color:#7a8798}
        .admin-dashboard .history-status{display:inline-flex;align-items:center;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700}
        .admin-dashboard .history-status.parkir,.admin-dashboard .history-status.disetujui{background:#e9f8ef;color:#167443}
        .admin-dashboard .history-status.keluar{background:#edf1f6;color:#58677a}
        .admin-dashboard .history-status.menunggu{background:#fff6df;color:#9b6b08}
        .admin-dashboard .history-status.ditolak{background:#fff0f0;color:#b83b42}
        .admin-dashboard .admin-action-form{display:flex;gap:6px;align-items:center}
        .admin-dashboard .admin-action-button{min-height:27px;padding:0 9px;border:0;border-radius:7px;font-size:10px;font-weight:700;cursor:pointer}
        .admin-dashboard .admin-action-button.exit{background:#fff0f0;color:#b83b42}
        .admin-dashboard .admin-action-button.approve{background:#e9f8ef;color:#167443}
        .admin-dashboard .admin-action-button.reject{background:#fff0f0;color:#b83b42}
        .admin-dashboard .admin-action-button.delete{background:#fff0f0;color:#b83b42;}
        .admin-dashboard .admin-profile-dialog{position:fixed;width:min(100% - 32px,480px);max-height:min(90vh,720px);margin:auto;padding:27px;overflow-y:auto;border:1px solid #e7edf5;border-radius:16px;background:#fff;box-shadow:0 24px 80px rgba(18,39,68,.24);color:#273a53}
        .admin-dashboard .admin-profile-dialog::backdrop{background:rgba(17,33,55,.52);backdrop-filter:blur(3px)}
        .admin-dashboard .admin-profile-dialog .profile-dialog-heading{margin:0 36px 21px 0}
        .admin-dashboard .admin-profile-dialog .profile-dialog-heading h2{margin-top:5px;color:#233650;font-size:21px;font-weight:800}
        .admin-dashboard .admin-profile-dialog .profile-dialog-heading p{margin-top:5px;color:#7a879a;font-size:11px}
        .admin-dashboard .admin-profile-dialog .profile-edit-form{display:grid;gap:15px}
        .admin-dashboard .admin-profile-dialog .profile-form-field{display:grid;gap:6px;color:#43536a;font-size:11px;font-weight:700}
        .admin-dashboard .admin-profile-dialog .profile-form-field input{width:100%;min-height:42px;padding:0 12px;border:1px solid #dfe6ef;border-radius:8px;background:#fff;color:#273a53;font:inherit;font-size:12px}
        .admin-dashboard .admin-profile-dialog .profile-form-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:5px}
        .admin-dashboard .admin-profile-dialog .profile-cancel-button,.admin-dashboard .admin-profile-dialog .profile-save-button{min-height:39px;padding:0 14px;border:1px solid #dfe6ef;border-radius:8px;background:#fff;color:#607087;cursor:pointer;font-size:10px;font-weight:700}
        .admin-dashboard .admin-profile-dialog .profile-save-button{border-color:#1c579c;background:#1c579c;color:#fff}
        .admin-dashboard .admin-profile-dialog .qr-dialog-close{position:absolute;top:17px;right:17px;width:30px;height:30px;border:1px solid #e5ebf3;border-radius:50%;background:#f7f9fc;color:#718096;font-size:20px;cursor:pointer}
        @media(max-width:850px){.admin-dashboard .admin-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){.admin-dashboard .admin-panel{padding:18px;margin-bottom:16px}.admin-dashboard .admin-capacity-grid,.admin-dashboard .admin-form-grid{grid-template-columns:1fr}.admin-dashboard .admin-section-heading{flex-direction:column}.admin-dashboard .admin-banner-actions{width:100%}}

        /* ===== ADMIN DASHBOARD LAYOUT REFINEMENT ===== */
        body.admin-dashboard {
            font-size: 14px;
            line-height: 1.5;
        }

        .admin-dashboard .dashboard-shell {
            min-height: 100vh;
            align-items: stretch;
        }

        .admin-dashboard .dashboard-sidebar {
            flex: 0 0 248px;
            width: 248px;
        }

        .admin-dashboard .dashboard-main {
            flex: 1 1 auto;
            width: calc(100% - 248px);
            min-width: 0;
            padding: 22px 28px 34px;
        }

        .admin-dashboard .dashboard-topbar {
            min-height: 78px;
            margin-bottom: 18px;
            padding: 17px 22px;
        }

        .admin-dashboard .topbar-eyebrow {
            font-size: 10px;
            letter-spacing: 1.1px;
        }

        .admin-dashboard .topbar-heading h1 {
            font-size: 21px;
            line-height: 1.3;
        }

        .admin-dashboard .topbar-date,
        .admin-dashboard .logout-link {
            min-height: 36px;
            padding: 0 13px;
            font-size: 11px;
        }

        .admin-dashboard .member-banner {
            min-height: 150px;
            margin-bottom: 20px;
            padding: 27px 30px;
            gap: 20px;
        }

        .admin-dashboard .member-profile {
            gap: 17px;
        }

        .admin-dashboard .avatar.avatar-large {
            width: 62px;
            height: 62px;
            flex: 0 0 62px;
            font-size: 20px;
        }

        .admin-dashboard .member-name-row h2 {
            font-size: 19px;
            line-height: 1.35;
        }

        .admin-dashboard .admin-banner-subtitle {
            font-size: 12px;
        }

        .admin-dashboard .admin-banner-meta {
            font-size: 11px;
        }

        .admin-dashboard .admin-edit-cta {
            min-height: 40px;
            padding: 0 16px;
            font-size: 11px;
        }

        .admin-dashboard .metric-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin: 0 0 20px;
        }

        .admin-dashboard .metric-card {
            display: flex;
            min-width: 0;
            min-height: 150px;
            padding: 20px;
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            gap: 7px;
            border-radius: 14px;
        }

        .admin-dashboard .metric-card .metric-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            font-size: 18px;
        }

        .admin-dashboard .metric-card .metric-label {
            display: block;
            margin: 5px 0 0;
            font-size: 12px;
            line-height: 1.45;
        }

        .admin-dashboard .metric-card .metric-value {
            display: block;
            max-width: 100%;
            margin: 0;
            overflow-wrap: anywhere;
            font-size: 25px;
            line-height: 1.25;
        }

        .admin-dashboard .admin-panel {
            margin-bottom: 20px;
            padding: 25px;
            border-radius: 15px;
        }

        .admin-dashboard .admin-section-heading {
            margin-bottom: 20px;
        }

        .admin-dashboard .admin-section-heading h2 {
            font-size: 18px;
            line-height: 1.4;
        }

        .admin-dashboard .admin-section-heading p {
            font-size: 12px;
            line-height: 1.5;
        }

        .admin-dashboard .admin-capacity-grid {
            gap: 28px;
        }

        .admin-dashboard .admin-capacity-head {
            font-size: 13px;
        }

        .admin-dashboard .admin-capacity-foot {
            font-size: 11px;
        }

        .admin-dashboard .admin-form-grid {
            gap: 18px;
        }

        .admin-dashboard .admin-form-field {
            gap: 8px;
            font-size: 12px;
        }

        .admin-dashboard .admin-form-field input,
        .admin-dashboard .admin-form-field select {
            min-height: 44px;
            font-size: 13px;
        }

        .admin-dashboard .admin-primary-button {
            min-height: 42px;
            padding: 0 17px;
            font-size: 12px;
        }

        .admin-dashboard .admin-table {
            font-size: 12px;
        }

        .admin-dashboard .admin-table th {
            padding: 14px 13px;
            font-size: 11px;
        }

        .admin-dashboard .admin-table td {
            padding: 14px 13px;
            font-size: 11px;
        }

        .admin-dashboard .dashboard-footer {
            padding: 18px 0 8px;
            font-size: 11px;
        }

        @media (max-width: 1100px) {
            .admin-dashboard .dashboard-sidebar {
                flex-basis: 220px;
                width: 220px;
            }

            .admin-dashboard .dashboard-main {
                width: calc(100% - 220px);
                padding: 20px;
            }

            .admin-dashboard .metric-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .admin-dashboard .dashboard-sidebar {
                flex-basis: 100%;
                width: 100%;
            }

            .admin-dashboard .dashboard-main {
                width: 100%;
                padding: 14px;
            }

            .admin-dashboard .dashboard-topbar {
                min-height: auto;
                padding: 15px;
            }

            .admin-dashboard .member-banner {
                padding: 22px;
                align-items: flex-start;
                flex-direction: column;
            }

            .admin-dashboard .metric-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .admin-dashboard .metric-card {
                min-height: 135px;
                padding: 15px;
            }

            .admin-dashboard .admin-panel {
                padding: 17px;
            }

            .admin-dashboard .admin-capacity-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }

        @media (max-width: 420px) {
            .admin-dashboard .metric-grid {
                grid-template-columns: 1fr;
            }
        }
        /* Memperjelas tulisan pada badge hijau Admin */
        .admin-dashboard .status-pill {
            background: #dcfce7 !important;
            color: #166534 !important;
            border: 1px solid #bbf7d0;
            font-weight: 700 !important;
            opacity: 1 !important;
        }

        .admin-dashboard .status-pill i {
        background: #16a34a !important;
        opacity: 1 !important;
    }

    </style>
</head>
<body class="member-dashboard admin-dashboard">
<div class="dashboard-shell">
    <aside class="dashboard-sidebar" aria-label="Navigasi dashboard Admin">
        <a class="sidebar-brand" href="<?= site_url('admin/dashboard') ?>">
            <span class="sidebar-brand-mark">P</span>
            <span><strong>PARKIRKU</strong><small>UNIVERSITAS PANCASILA</small></span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="sidebar-nav">
            <a class="sidebar-link is-active" href="#dashboard"><span>⌂</span>Dasbor</a>
            <a class="sidebar-link" href="#kendaraan-masuk"><span>＋</span>Kendaraan Masuk</a>
            <a class="sidebar-link" href="#data-kendaraan"><span>▤</span>Data Kendaraan</a>
            <a class="sidebar-link" href="#pengajuan-civitas"><span>♙</span>Pengajuan Civitas</a>
            <a class="sidebar-link" href="<?= site_url('admin/laporan') ?>"><span>◷</span>Laporan</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-label">TAUTAN CEPAT</div>
            <a class="sidebar-link" href="<?= base_url() ?>"><span>↗</span>Website PARKIRKU</a>
            <a class="sidebar-link" href="mailto:parkir@univpancasila.ac.id"><span>✉</span>Hubungi Bantuan</a>
            <a class="sidebar-link" href="<?= site_url('admin/logout') ?>">
                <span>↪</span>Keluar
            </a>
    <div class="sidebar-copyright">© <?= date('Y') ?> PARKIRKU UP</div>
</div>
    </aside>

    <main class="dashboard-main" id="dashboard">
        <header class="dashboard-topbar">
            <div class="topbar-heading">
                <span class="topbar-eyebrow">PORTAL ADMINISTRATOR</span>
                <h1>Dasbor Admin</h1>
            </div>
            <div class="topbar-actions">
                <span class="topbar-date"><?= date('d/m/Y') ?></span>
                <span class="logout-link" style="cursor:default">Administrator</span>
            </div>
        </header>

        <?php if ($sukses): ?>
            <div class="admin-alert success" role="status"><?= esc($sukses) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="admin-alert danger" role="alert"><?= esc($error) ?></div>
        <?php endif; ?>

        <section class="member-banner" aria-label="Profil Administrator">
            <div class="member-banner-pattern" aria-hidden="true"></div>
            <div class="member-profile">
                <div class="avatar avatar-large"><?= esc($inisialAdmin ?: 'A') ?></div>
                <div class="member-profile-info">
                    <div class="member-name-row">
                        <h2><?= esc($namaAdmin) ?></h2>
                        <span class="admin-role-pill">Administrator</span>
                    </div>
                    <p class="admin-banner-subtitle">Pengelola Operasional Parkir · Universitas Pancasila</p>
                    <div class="admin-banner-meta">
                        <span>🛡️ Akun Administrator PARKIRKU</span>
                        <span>📅 <?= date('d F Y') ?></span>
                    </div>
                </div>
            </div>
            <div class="admin-banner-actions">
                <button class="admin-edit-cta" type="button" data-open-profile>✎ Edit Profil</button>
            </div>
        </section>

        <section class="metric-grid" aria-label="Ringkasan parkir">
            <article class="metric-card">
                <div class="metric-icon">🚗</div>
                <p class="metric-label">Total Kendaraan Tercatat</p>
                <div class="metric-value"><?= (int) ($statistik['total'] ?? 0) ?></div>
            </article>
            <article class="metric-card">
                <div class="metric-icon">🅿️</div>
                <p class="metric-label">Sedang Berada di Kampus</p>
                <div class="metric-value green"><?= (int) ($statistik['sedangParkir'] ?? 0) ?></div>
            </article>
            <article class="metric-card">
                <div class="metric-icon">🚙</div>
                <p class="metric-label">Kendaraan Sudah Keluar</p>
                <div class="metric-value red"><?= (int) ($statistik['keluar'] ?? 0) ?></div>
            </article>
            <article class="metric-card">
                <div class="metric-icon">💰</div>
                <p class="metric-label">Total Pendapatan Kas</p>
                <div class="metric-value"><?= $rupiah($statistik['pendapatan'] ?? 0) ?></div>
            </article>
        </section>

        <section class="dashboard-panel admin-panel" id="kapasitas">
            <div class="admin-section-heading">
                <div>
                    <h2>Ketersediaan Slot Parkir</h2>
                    <p>Pantau kapasitas area parkir Mobil dan Motor.</p>
                </div>
            </div>
            <div class="admin-capacity-grid">
                <?php foreach (['Mobil', 'Motor'] as $tipe): ?>
                    <?php
                        $dataKapasitas = $kapasitas[$tipe] ?? ['kapasitas' => 0, 'terpakai' => 0, 'tersedia' => 0];
                        $jumlah = (int) $dataKapasitas['kapasitas'];
                        $terpakai = (int) $dataKapasitas['terpakai'];
                        $tersedia = (int) $dataKapasitas['tersedia'];
                        $persen = $jumlah > 0 ? round(($terpakai / $jumlah) * 100) : 0;
                    ?>
                    <div>
                        <div class="admin-capacity-head">
                            <span>Parkir <?= esc($tipe) ?></span>
                            <strong><?= $tersedia ?> / <?= $jumlah ?> Slot Tersedia</strong>
                        </div>
                        <div class="admin-progress">
                            <span class="<?= $tipe === 'Motor' ? 'motor' : '' ?>" style="width:<?= min(100, $persen) ?>%"></span>
                        </div>
                        <div class="admin-capacity-foot">
                            <span>Terpakai: <?= $terpakai ?> (<?= $persen ?>%)</span>
                            <span>Sisa: <?= $tersedia ?> slot</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="dashboard-panel admin-panel" id="kendaraan-masuk">
            <div class="admin-section-heading">
                <div>
                    <h2>Catat Kendaraan Masuk</h2>
                    <p>Tarif Motor Rp2.000/jam dan Mobil Rp5.000/jam. Diskon 10% mulai 10 jam.</p>
                </div>
            </div>
            <form action="<?= site_url('admin/kendaraan/masuk') ?>" method="post">
                <?= csrf_field() ?>
                <div class="admin-form-grid">
                    <label class="admin-form-field">
                        Nomor Polisi
                        <input type="text" name="plat" placeholder="Contoh: B 1234 UP"
                               value="<?= esc(old('plat')) ?>" maxlength="15" required>
                    </label>
                    <label class="admin-form-field">
                        Jenis Kendaraan
                        <select name="tipe" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="Motor" <?= old('tipe') === 'Motor' ? 'selected' : '' ?>>Motor</option>
                            <option value="Mobil" <?= old('tipe') === 'Mobil' ? 'selected' : '' ?>>Mobil</option>
                        </select>
                    </label>
                    <label class="admin-form-field">
                        Kategori Pengendara
                        <select name="peran" required>
                            <option value="">-- Pilih Kategori --</option>
                            <option value="Dosen/Staf/Mahasiswa" <?= old('peran') === 'Dosen/Staf/Mahasiswa' ? 'selected' : '' ?>>Dosen / Staf / Mahasiswa</option>
                            <option value="Mitra" <?= old('peran') === 'Mitra' ? 'selected' : '' ?>>Mitra</option>
                        </select>
                    </label>
                </div>
                <div style="margin-top:18px">
                    <button type="submit" class="admin-primary-button">＋ Catat Kendaraan Masuk</button>
                </div>
            </form>
        </section>

        <section class="dashboard-panel admin-panel" id="data-kendaraan">
            <div class="admin-section-heading">
                <div>
                    <h2>Data Kendaraan di Kawasan Kampus UP</h2>
                    <p>Riwayat kendaraan yang tercatat dalam sistem parkir.</p>
                </div>
                <span class="status-pill"><i></i><?= count($kendaraan) ?> Data</span>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No.</th><th>Nomor Polisi</th><th>Tipe</th><th>Kategori</th>
                            <th>Tanggal Masuk</th><th>Jam Masuk</th><th>Tanggal Keluar</th>
                            <th>Jam Keluar</th><th>Durasi</th><th>Biaya</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($kendaraan)): ?>
                        <tr><td colspan="12" class="empty-cell">Belum ada catatan kendaraan di area parkir.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kendaraan as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><strong><?= esc($item['plat']) ?></strong></td>
                                <td><?= esc($item['tipe']) ?></td>
                                <td><?= esc($item['peran'] ?? 'Umum') ?></td>
                                <td><?= $tanggal($item['waktu_masuk']) ?></td>
                                <td><?= $jam($item['waktu_masuk']) ?></td>
                                <td><?= $tanggal($item['waktu_keluar'] ?? null) ?></td>
                                <td><?= $jam($item['waktu_keluar'] ?? null) ?></td>
                                <td><?= (int) ($item['durasi_tampil'] ?? 0) ?> jam</td>
                                <td><strong><?= $rupiah($item['biaya_tampil'] ?? 0) ?></strong></td>
                                <td>
                                    <?php if ($item['status'] === 'Parkir'): ?>
                                        <span class="history-status parkir">Parkir</span>
                                    <?php else: ?>
                                        <span class="history-status keluar">Keluar</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['status'] === 'Parkir'): ?>
                                        <form action="<?= site_url('admin/kendaraan/keluar') ?>" method="post"
                                              onsubmit="return confirm('Catat kendaraan ini keluar?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                            <button type="submit" class="admin-action-button exit">Catat Keluar</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#8591a1">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dashboard-panel admin-panel" id="pengajuan-civitas">
            <div class="admin-section-heading">
                <div>
                    <h2>Pengajuan Kendaraan Civitas</h2>
                    <p>Daftar permohonan penambahan kendaraan dari Civitas.</p>
                </div>
                <span class="status-pill"><i></i><?= count($pengajuan) ?> Pengajuan</span>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table" style="min-width:760px">
                    <thead>
                        <tr>
                            <th>No.</th><th>Nama Civitas</th><th>NPM / NIP</th><th>Nomor Polisi</th>
                            <th>Jenis Kendaraan</th><th>Tanggal Pengajuan</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($pengajuan)): ?>
                        <?php foreach ($pengajuan as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><strong><?= esc($item['civitas_nama']) ?></strong></td>
                                <td><?= esc($item['civitas_npm']) ?></td>
                                <td><strong><?= esc($item['plat']) ?></strong></td>
                                <td><?= esc($item['tipe']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($item['created_at'])) ?></td>
                                <td>
                                   
<?php if ($item['status'] === 'Menunggu'): ?>

    <div class="admin-action-form">
        <form action="<?= site_url('admin/pengajuan/proses') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">

            <button type="submit" name="aksi" value="setujui"
                    class="admin-action-button approve"
                    onclick="return confirm('Setujui pengajuan kendaraan ini?')">
                Setujui
            </button>

            <button type="submit" name="aksi" value="tolak"
                    class="admin-action-button reject"
                    onclick="return confirm('Tolak pengajuan kendaraan ini?')">
                Tolak
            </button>
        </form>

        <form action="<?= site_url('admin/pengajuan/hapus') ?>" method="post"
              onsubmit="return confirm('Yakin ingin menghapus pengajuan kendaraan ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">

            <button type="submit" class="admin-action-button delete">
                Hapus
            </button>
        </form>
    </div>

<?php elseif ($item['status'] === 'Ditolak'): ?>

    <div class="admin-action-form">
        <span style="color:#8591a1">Sudah diproses</span>

        <form action="<?= site_url('admin/pengajuan/hapus') ?>" method="post"
              onsubmit="return confirm('Yakin ingin menghapus pengajuan yang ditolak ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">

            <button type="submit" class="admin-action-button delete">
                Hapus
            </button>
        </form>
    </div>

<?php else: ?>

    <span style="color:#8591a1">Sudah diproses</span>

<?php endif; ?>

                                </td>
                                <td>
                                    <?php if ($item['status'] === 'Menunggu'): ?>
                                        <form action="<?= site_url('admin/pengajuan/proses') ?>" method="post" class="admin-action-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                            <button type="submit" name="aksi" value="setujui" class="admin-action-button approve"
                                                    onclick="return confirm('Setujui pengajuan kendaraan ini?')">Setujui</button>
                                            <button type="submit" name="aksi" value="tolak" class="admin-action-button reject"
                                                    onclick="return confirm('Tolak pengajuan kendaraan ini?')">Tolak</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#8591a1">Sudah diproses</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="empty-cell">Belum ada pengajuan kendaraan dari Civitas.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="dashboard-footer">© <?= date('Y') ?> PARKIRKU · Universitas Pancasila</footer>
    </main>
</div>

<dialog class="profile-dialog admin-profile-dialog" aria-labelledby="admin-profile-title">
    <button class="qr-dialog-close" type="button" aria-label="Tutup" data-close-profile>×</button>
    <div class="profile-dialog-heading">
        <span class="qr-dialog-kicker">PARKIRKU · PENGATURAN AKUN</span>
        <h2 id="admin-profile-title">Edit Profil</h2>
        <p>Perbarui nama dan username akun Administrator Anda.</p>
    </div>
    <form class="profile-edit-form" action="<?= site_url('admin/profil/update') ?>" method="post">
        <?= csrf_field() ?>
        <label class="profile-form-field">Nama Admin
            <input type="text" name="nama" maxlength="100" value="<?= esc($user['nama'] ?? '') ?>" required>
        </label>
        <label class="profile-form-field">Username
            <input type="text" name="username" maxlength="50" value="<?= esc($user['username'] ?? '') ?>" required>
        </label>
        <div class="profile-form-actions">
            <button class="profile-cancel-button" type="button" data-close-profile>Batal</button>
            <button class="profile-save-button" type="submit">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileDialog = document.querySelector('.admin-profile-dialog');
    document.querySelectorAll('[data-open-profile]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (profileDialog) profileDialog.showModal();
        });
    });
    document.querySelectorAll('[data-close-profile]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (profileDialog) profileDialog.close();
        });
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
