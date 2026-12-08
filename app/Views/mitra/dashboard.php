<?php
$sukses = session()->getFlashdata('sukses');
$error = session()->getFlashdata('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mitra | PARKIRKU UP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/member-dashboard.css') ?>">
    <style>
        .mitra-dashboard .mitra-profile-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 24px}
        .mitra-dashboard .mitra-profile-item{min-width:0;padding-bottom:13px;border-bottom:1px solid #edf1f6}
        .mitra-dashboard .mitra-profile-item small{display:block;margin-bottom:6px;color:#718096;font-size:11px}
        .mitra-dashboard .mitra-profile-item strong{display:block;color:#263b55;font-size:13px;overflow-wrap:anywhere}
        .mitra-dashboard .mitra-status{display:inline-flex;align-items:center;gap:7px;width:fit-content;padding:6px 11px;border-radius:20px;background:#e9f8ef;color:#167443;font-size:11px;font-weight:700}
        .mitra-dashboard .mitra-status:before{content:"";width:7px;height:7px;border-radius:50%;background:#20a45a}
        .mitra-dashboard .mitra-edit-form label{display:block;margin-bottom:7px;color:#43536a;font-size:11px;font-weight:700}
        .mitra-dashboard .mitra-edit-form input{width:100%;min-height:42px;padding:9px 12px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#263b55;font:inherit;font-size:12px}
        .mitra-dashboard .mitra-edit-form input:focus{outline:none;border-color:#6c94c8;box-shadow:0 0 0 3px rgba(53,111,183,.10)}
        .mitra-dashboard .mitra-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
        .mitra-dashboard .mitra-form-actions{display:flex;flex-wrap:wrap;gap:9px;margin-top:18px}
        .mitra-dashboard .mitra-button{display:inline-flex;min-height:38px;align-items:center;justify-content:center;padding:0 14px;border:1px solid #dce5f0;border-radius:9px;background:#fff;color:#40536d;font-size:11px;font-weight:700;cursor:pointer;text-decoration:none}
        .mitra-dashboard .mitra-button.primary{border-color:#245b9b;background:#245b9b;color:#fff}
        .mitra-dashboard .mitra-table-wrap{width:100%;overflow-x:auto;border:1px solid #e8edf4;border-radius:11px}
        .mitra-dashboard .mitra-history-table{width:100%;min-width:760px;border-collapse:collapse;font-size:11px}
        .mitra-dashboard .mitra-history-table th{padding:13px 12px;background:#f4f7fb;color:#52647c;text-align:left;white-space:nowrap;font-weight:700}
        .mitra-dashboard .mitra-history-table td{padding:13px 12px;border-top:1px solid #edf1f6;color:#40536d;white-space:nowrap}
        .mitra-dashboard .mitra-history-table tbody tr:hover{background:#fafcff}
        .mitra-dashboard .mitra-history-status{display:inline-flex;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700}
        .mitra-dashboard .mitra-history-status.parkir{background:#e9f8ef;color:#167443}
        .mitra-dashboard .mitra-history-status.keluar{background:#edf1f6;color:#58677a}
        .mitra-dashboard .mitra-empty{padding:28px 14px!important;color:#7a8798!important;text-align:center}
        .mitra-dashboard .mitra-section-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:15px;margin-bottom:18px}
        .mitra-dashboard .mitra-section-heading h2{margin:0}
        .mitra-dashboard .mitra-section-heading p{margin:6px 0 0;color:#77869a;font-size:11px}
        .mitra-dashboard .mitra-banner-subtitle{margin:7px 0 0;color:rgba(255,255,255,.82);font-size:12px}
        .mitra-dashboard .mitra-banner-actions{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:9px}
        .mitra-dashboard .mitra-edit-cta{min-height:38px;padding:0 14px;border:1px solid rgba(255,255,255,.55);border-radius:9px;background:rgba(255,255,255,.12);color:#fff;font-size:11px;font-weight:700;cursor:pointer}
        .mitra-dashboard .mitra-alert{margin-top:14px;padding:12px 15px;border:1px solid transparent;border-radius:10px;font-size:12px}
        .mitra-dashboard .mitra-alert.success{border-color:#bce8ce;background:#effaf3;color:#167443}
        .mitra-dashboard .mitra-alert.danger{border-color:#f4cccc;background:#fff3f3;color:#a23232}
        @media(max-width:700px){.mitra-dashboard .mitra-profile-grid,.mitra-dashboard .mitra-form-grid{grid-template-columns:1fr}.mitra-dashboard .mitra-section-heading{flex-direction:column}.mitra-dashboard .mitra-banner-actions{width:100%}}
        /* ===== FINAL POLISH DASHBOARD MITRA ===== */

        /* Jarak antar panel */
        .mitra-dashboard .dashboard-panel {
            margin-bottom: 20px;
            padding: 25px;
        }

        /* Jarak isi panel */
        .mitra-dashboard .mitra-section-heading {
            margin-bottom: 22px;
        }

        .mitra-dashboard .mitra-section-heading h2 {
            font-size: 19px;
            line-height: 1.4;
        }

        .mitra-dashboard .mitra-section-heading p {
            font-size: 11px;
            line-height: 1.6;
        }

        /* Informasi akun */
        .mitra-dashboard .mitra-profile-grid {
            column-gap: 30px;
            row-gap: 20px;
        }

        .mitra-dashboard .mitra-profile-item {
            padding-bottom: 15px;
        }

        /* Tabel riwayat */
        .mitra-dashboard .mitra-table-wrap {
            margin-top: 15px;
        }

        .mitra-dashboard .mitra-history-table {
            font-size: 11px;
        }

        .mitra-dashboard .mitra-history-table th,
        .mitra-dashboard .mitra-history-table td {
            padding: 14px 13px;
        }

        /* Keterangan di bawah tabel */
        .mitra-dashboard .table-note {
            margin-top: 9px;
            font-size: 10px;
            line-height: 1.5;
            color: #718096;
        }

        /* Responsif */
        @media (max-width: 700px) {
            .mitra-dashboard .dashboard-panel {
                padding: 18px;
                margin-bottom: 16px;
            }

            .mitra-dashboard .mitra-section-heading h2 {
                font-size: 17px;
            }
        }
        /* ===== SPACING RINGKASAN MITRA ===== */

        /* Beri jarak setelah kartu ringkasan */
        .mitra-dashboard .metric-grid {
            margin-bottom: 28px;
            gap: 18px;
        }

        /* Beri ruang antar kartu */
        .mitra-dashboard .metric-card {
            min-height: 100px;
            padding: 20px;
        }

        /* Jarak isi informasi akun */
        .mitra-dashboard #informasi-akun {
            margin-top: 0;
            padding: 28px;
        }

        /* Jarak antar informasi */
        .mitra-dashboard .mitra-profile-grid {
            column-gap: 36px;
            row-gap: 20px;
        }

        /* Jarak antar panel */
        .mitra-dashboard #riwayat {
            margin-top: 22px;
        }
    </style>
</head>
<body class="member-dashboard mitra-dashboard">
<div class="dashboard-shell">
    <aside class="dashboard-sidebar" aria-label="Navigasi dashboard Mitra">
        <a class="sidebar-brand" href="<?= site_url('mitra/dashboard') ?>">
            <span class="sidebar-brand-mark">P</span>
            <span><strong>PARKIRKU</strong><small>UNIVERSITAS PANCASILA</small></span>
        </a>
        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="sidebar-nav">
            <a class="sidebar-link is-active" href="#dashboard"><span>⌂</span>Dasbor</a>
            <a class="sidebar-link" href="#profil"><span>♙</span>Profil Mitra</a>
            <a class="sidebar-link" href="#riwayat"><span>◷</span>Riwayat Parkir</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-label">TAUTAN CEPAT</div>
            <a class="sidebar-link" href="<?= base_url() ?>"><span>↗</span>Website PARKIRKU</a>
            <a class="sidebar-link" href="mailto:parkir@univpancasila.ac.id"><span>✉</span>Hubungi Bantuan</a>
            <div class="sidebar-copyright">© <?= date('Y') ?> PARKIRKU UP</div>
        </div>
    </aside>

    <main class="dashboard-main" id="dashboard">
        <header class="dashboard-topbar">
            <div class="topbar-heading">
                <span class="topbar-eyebrow">PORTAL MITRA PARKIR</span>
                <h1>Dasbor Mitra</h1>
            </div>
            <div class="topbar-actions">
                <span class="topbar-date"><?= date('d/m/Y') ?></span>
                <a class="logout-link" href="<?= site_url('mitra/logout') ?>">Keluar</a>
            </div>
        </header>

        <?php if ($sukses): ?>
            <div class="mitra-alert success" role="status"><?= esc($sukses) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mitra-alert danger" role="alert"><?= esc($error) ?></div>
        <?php endif; ?>

        <section class="member-banner" id="profil" aria-label="Profil Mitra">
            <div class="member-banner-pattern" aria-hidden="true"></div>
            <div class="member-profile">
                <div class="avatar avatar-large">M</div>
                <div class="member-profile-info">
                    <div class="member-name-row">
                        <h2><?= esc($user['nama'] ?? 'Mitra') ?></h2>
                        <span class="status-pill"><i></i>Member Aktif</span>
                    </div>
                    <p class="mitra-banner-subtitle"><?= esc($user['pic'] ?? 'Penanggung jawab belum diisi') ?> · Mitra PARKIRKU UP</p>
                    <div class="member-meta">
                        <span>✉ <?= esc($user['email'] ?? '-') ?></span>
                        <span>ID Mitra: <?= esc($user['id_mitra'] ?? '-') ?></span>
                    </div>
                </div>
            </div>
            <div class="mitra-banner-actions">
                <button class="mitra-edit-cta" type="button" data-open-profile>✎ Edit Profil</button>
            </div>
        </section>

        <section class="metric-grid" aria-label="Ringkasan akun Mitra">
            <article class="metric-card metric-blue">
                <div class="metric-icon">♙</div>
                <div><span class="metric-label">ID Mitra</span><strong class="metric-value"><?= esc($user['id_mitra'] ?? '-') ?></strong></div>
            </article>
            <article class="metric-card metric-purple">
                <div class="metric-icon">▣</div>
                <div><span class="metric-label">Nomor Polisi</span><strong class="metric-value"><?= esc($user['plat'] ?? '-') ?></strong><small><?= esc($user['tipe'] ?? '-') ?></small></div>
            </article>
            <article class="metric-card metric-green">
                <div class="metric-icon">◷</div>
                <div><span class="metric-label">Paket Langganan</span><strong class="metric-value"><?= esc($user['berlaku'] ?? '-') ?></strong><small>Masa berlaku member</small></div>
            </article>
        </section>

        <section class="dashboard-panel" id="informasi-akun">
            <div class="mitra-section-heading">
                <div>
                    <span class="panel-kicker">DATA KEANGGOTAAN</span>
                    <h2>Informasi Akun Mitra</h2>
                    <p>Informasi perusahaan dan penanggung jawab Mitra.</p>
                </div>
                <span class="mitra-status">Aktif</span>
            </div>

            <div class="mitra-profile-grid">
                <div class="mitra-profile-item"><small>ID Mitra</small><strong><?= esc($user['id_mitra'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Nama Perusahaan / Tenant</small><strong><?= esc($user['nama'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Penanggung Jawab (PIC)</small><strong><?= esc($user['pic'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Email</small><strong><?= esc($user['email'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Nomor Polisi</small><strong><?= esc($user['plat'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Jenis Kendaraan</small><strong><?= esc($user['tipe'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Paket Langganan</small><strong><?= esc($user['berlaku'] ?? '-') ?></strong></div>
                <div class="mitra-profile-item"><small>Status Member</small><strong>Aktif</strong></div>
            </div>

        </section>

        <!-- Popup Edit Profil: mengikuti pola modal Dashboard Civitas -->
        <dialog class="profile-dialog" aria-labelledby="mitra-profile-dialog-title">
            <button class="qr-dialog-close" type="button" aria-label="Tutup" data-close-profile>×</button>

            <div class="profile-dialog-heading">
                <span class="qr-dialog-kicker">PARKIRKU · PENGATURAN AKUN</span>
                <h2 id="mitra-profile-dialog-title">Edit Profil Mitra</h2>
                <p>Perbarui informasi perusahaan dan penanggung jawab Mitra.</p>
            </div>

            <form class="profile-edit-form"
                  action="<?= site_url('mitra/profil/update') ?>"
                  method="post">
                <?= csrf_field() ?>

                <label class="profile-form-field">
                    Nama Perusahaan / Tenant
                    <input type="text"
                           name="nama"
                           maxlength="150"
                           value="<?= esc($user['nama'] ?? '') ?>"
                           required>
                </label>

                <label class="profile-form-field">
                    Nama Penanggung Jawab (PIC)
                    <input type="text"
                           name="pic"
                           maxlength="150"
                           value="<?= esc($user['pic'] ?? '') ?>"
                           required>
                </label>

                <label class="profile-form-field">
                    Email
                    <input type="email"
                           name="email"
                           maxlength="254"
                           value="<?= esc($user['email'] ?? '') ?>"
                           required>
                </label>

                <div class="profile-form-actions">
                    <button class="profile-cancel-button" type="button" data-close-profile>
                        Batal
                    </button>
                    <button class="profile-save-button" type="submit">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </dialog>
        </section>

        <section class="dashboard-panel" id="riwayat">
            <div class="mitra-section-heading">
                <div>
                    <span class="panel-kicker">AKTIVITAS KENDARAAN</span>
                    <h2>Riwayat Parkir Kendaraan</h2>
                    <p>Daftar aktivitas parkir kendaraan Mitra.</p>
                </div>
            </div>
            <div class="mitra-table-wrap">
                <table class="mitra-history-table">
                    <thead>
                        <tr>
                            <th>No.</th><th>Nomor Polisi</th><th>Jenis Kendaraan</th>
                            <th>Waktu Masuk</th><th>Waktu Keluar</th><th>Durasi</th><th>Biaya</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($riwayatParkir)): ?>
                            <?php foreach ($riwayatParkir as $index => $item): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= esc($item['plat'] ?? '-') ?></strong></td>
                                    <td><?= esc($item['tipe'] ?? '-') ?></td>
                                    <td><?= !empty($item['waktu_masuk']) ? esc(date('d/m/Y H:i', strtotime($item['waktu_masuk']))) : '-' ?></td>
                                    <td><?= !empty($item['waktu_keluar']) ? esc(date('d/m/Y H:i', strtotime($item['waktu_keluar']))) : '-' ?></td>
                                    <td><?= ($item['durasi_jam'] ?? null) !== null ? esc($item['durasi_jam']) . ' jam' : '-' ?></td>
                                    <td>Rp <?= number_format((float) ($item['biaya'] ?? 0), 0, ',', '.') ?></td>
                                    <td>
                                        <?php if (($item['status'] ?? '') === 'Parkir'): ?>
                                            <span class="mitra-history-status parkir">Parkir</span>
                                        <?php else: ?>
                                            <span class="mitra-history-status keluar">Keluar</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="mitra-empty">Belum ada riwayat parkir kendaraan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="table-note">Geser tabel ke samping untuk melihat seluruh informasi.</p>
        </section>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileDialog = document.querySelector('.profile-dialog');

    document.querySelectorAll('[data-open-profile]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (profileDialog && !profileDialog.open) {
                profileDialog.showModal();
            }
        });
    });

    document.querySelectorAll('[data-close-profile]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (profileDialog && profileDialog.open) {
                profileDialog.close();
            }
        });
    });

    // Tutup popup jika pengguna menekan area gelap di luar card.
    if (profileDialog) {
        profileDialog.addEventListener('click', function (event) {
            if (event.target === profileDialog) {
                profileDialog.close();
            }
        });
    }
});
</script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
