<?php
$user = $user ?? [];
$kendaraan = $kendaraan ?? [];
$statistik = $statistik ?? [];
$filter = $filter ?? 'Semua';

$rupiah = fn($angka) => 'Rp ' . number_format((int) $angka, 0, ',', '.');
$tanggal = fn($waktu) => $waktu ? date('d/m/Y', strtotime($waktu)) : '-';
$jam = fn($waktu) => $waktu ? date('H:i:s', strtotime($waktu)) : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Parkir | PARKIRKU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/member-dashboard.css') ?>">
    <style>
        .report-page {font-size:14px;line-height:1.5}
        .report-page .dashboard-main {flex:1 1 auto;width:calc(100% - 248px);min-width:0;padding:22px 28px 34px}
        .report-page .dashboard-sidebar {flex:0 0 248px;width:248px}
        .report-page .dashboard-topbar {min-height:78px;margin-bottom:20px;padding:17px 22px}
        .report-page .topbar-heading h1 {font-size:21px}
        .report-page .report-heading {display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:20px}
        .report-page .report-heading h2 {margin:0;color:#203b5c;font-size:25px;font-weight:800}
        .report-page .report-heading p {margin:5px 0 0;color:#7a8798;font-size:13px}
        .report-page .report-print-button {display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 16px;border:0;border-radius:9px;background:#245b9b;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
        .report-page .report-stats {display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:20px}
        .report-page .report-stat {min-width:0;min-height:126px;padding:20px;border:1px solid #e9eef5;border-radius:14px;background:#fff;box-shadow:0 5px 18px rgba(30,55,85,.04)}
        .report-page .report-stat-label {display:block;margin-bottom:12px;color:#7a8798;font-size:12px}
        .report-page .report-stat-value {display:block;color:#263b55;font-size:25px;font-weight:800;line-height:1.25;overflow-wrap:anywhere}
        .report-page .report-stat-value.green {color:#16834c}
        .report-page .report-stat-value.red {color:#cf4651}
        .report-page .report-stat-value.blue {color:#2469b6}
        .report-page .report-panel {margin-bottom:20px;padding:24px;border:1px solid #e9eef5;border-radius:15px;background:#fff;box-shadow:0 5px 18px rgba(30,55,85,.04)}
        .report-page .report-panel h3 {margin:0 0 17px;color:#263b55;font-size:18px;font-weight:800}
        .report-page .report-filter {display:grid;grid-template-columns:minmax(240px,420px) auto;align-items:end;gap:12px}
        .report-page .report-filter label {display:block;margin-bottom:7px;color:#43536a;font-size:12px;font-weight:700}
        .report-page .report-filter select {width:100%;min-height:43px;padding:0 12px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#263b55;font-size:13px}
        .report-page .report-filter-actions {display:flex;gap:8px}
        .report-page .report-filter-actions button,.report-page .report-filter-actions a {display:inline-flex;min-height:42px;align-items:center;justify-content:center;padding:0 14px;border:0;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none}
        .report-page .report-filter-actions button {background:#245b9b;color:#fff}
        .report-page .report-filter-actions a {background:#edf1f6;color:#52647c}
        .report-page .report-table-head {display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:17px}
        .report-page .report-table-head h3 {margin:0 0 4px}
        .report-page .report-table-head p {margin:0;color:#7a8798;font-size:12px}
        .report-page .report-count {padding:6px 10px;border-radius:20px;background:#eaf2fc;color:#245b9b;font-size:11px;font-weight:700;white-space:nowrap}

        .report-page .report-print-cards {display:none}
        .report-page .report-print-portrait {display:none}
        .report-page .report-table-wrap {width:100%;overflow-x:auto;border:1px solid #e8edf4;border-radius:11px}
        .report-page .report-table {width:100%;min-width:1080px;margin:0;border-collapse:collapse;font-size:12px}
        .report-page .report-table th {padding:14px 12px;background:#f3f7fc;color:#52647c;text-align:left;font-size:11px;font-weight:700;white-space:nowrap}
        .report-page .report-table td {padding:14px 12px;border-top:1px solid #edf1f6;color:#40536d;font-size:11px;white-space:nowrap;vertical-align:middle}
        .report-page .report-table tbody tr:hover {background:#fafcff}
        .report-page .report-status {display:inline-flex;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:700}
        .report-page .report-status.parkir {background:#e9f8ef;color:#167443}
        .report-page .report-status.keluar {background:#edf1f6;color:#58677a}
        .report-page .report-empty {padding:35px 15px!important;text-align:center;color:#8591a1!important}
        .report-page .report-footer {padding:20px 0 5px;color:#8995a5;text-align:center;font-size:11px}
        @media(max-width:1100px){.report-page .report-main{padding:20px}.report-page .report-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){
            .report-page .dashboard-sidebar{flex-basis:100%;width:100%}
            .report-page .dashboard-main{width:100%;padding:14px}
            .report-page .report-heading{align-items:flex-start;flex-direction:column}
            .report-page .report-heading h2{font-size:22px}
            .report-page .report-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
            .report-page .report-stat{min-height:112px;padding:15px}
            .report-page .report-stat-value{font-size:21px}
            .report-page .report-panel{padding:17px}
            .report-page .report-filter{grid-template-columns:1fr}
            .report-page .report-filter-actions{flex-wrap:wrap}
        }
        @media(max-width:420px){.report-page .report-stats{grid-template-columns:1fr}}
        @media print {
            @page { size: A4 portrait; margin: 12mm; }

            /* Override aturan print global member-dashboard.css yang menyembunyikan body * untuk cetak QR. */
            .report-page,
            .report-page * {
                visibility: visible !important;
            }
            html, body.report-page {
                display:block!important;width:100%!important;height:auto!important;min-height:0!important;
                margin:0!important;padding:0!important;overflow:visible!important;background:#fff!important;
                color:#222!important;font-size:11px!important;-webkit-print-color-adjust:exact!important;
                print-color-adjust:exact!important;
            }
            .report-page .dashboard-shell {
                display:block!important;width:100%!important;min-height:0!important;height:auto!important;
                margin:0!important;padding:0!important;overflow:visible!important;background:#fff!important;
            }
            .report-page .dashboard-sidebar,.report-page .dashboard-topbar,
            .report-page .no-print,.report-page .report-footer {display:none!important}
            .report-page .dashboard-main,.report-page .report-main {
                display:block!important;position:static!important;width:100%!important;max-width:none!important;
                min-width:0!important;height:auto!important;min-height:0!important;margin:0!important;
                padding:0!important;overflow:visible!important;background:#fff!important;color:#222!important;
            }
            .report-page .report-heading {display:block!important;margin:0 0 12px!important;visibility:visible!important}
            .report-page .report-heading h2 {font-size:20px!important;color:#173b65!important;margin:0 0 4px!important}
            .report-page .report-heading p {font-size:11px!important;color:#444!important}
            .report-page .report-stats {
                display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;
                gap:8px!important;margin:0 0 12px!important;
            }
            .report-page .report-stat {
                display:block!important;min-height:0!important;margin:0!important;padding:9px 11px!important;
                border:1px solid #ccc!important;border-radius:4px!important;box-shadow:none!important;background:#fff!important;
                break-inside:avoid;
            }
            .report-page .report-stat-label {display:block!important;font-size:10px!important;color:#444!important;margin-bottom:4px!important}
            .report-page .report-stat-value {display:block!important;font-size:16px!important;color:#222!important}
            .report-page .report-panel:not(.no-print) {
                display:block!important;position:static!important;visibility:visible!important;opacity:1!important;
                height:auto!important;max-height:none!important;overflow:visible!important;margin:0!important;
                padding:11px!important;border:1px solid #ccc!important;border-radius:4px!important;
                box-shadow:none!important;background:#fff!important;
            }
            .report-page .report-table-head {display:block!important;margin:0 0 9px!important}
            .report-page .report-table-head h3 {font-size:15px!important;color:#222!important;margin:0 0 3px!important}
            .report-page .report-table-head p {font-size:10px!important;color:#444!important}
            .report-page .report-count {font-size:10px!important;color:#222!important;background:#eee!important}
            .report-page .report-table-wrap {display:none!important}
            .report-page .report-print-cards {display:none!important}
            .report-page .report-print-portrait {display:block!important;width:100%!important;overflow:visible!important}
            .report-page table.report-portrait-table {
                display:table!important;width:100%!important;min-width:0!important;table-layout:fixed!important;
                border-collapse:collapse!important;border-spacing:0!important;background:#fff!important;
            }
            .report-page .report-portrait-table thead {display:table-header-group!important}
            .report-page .report-portrait-table tbody {display:table-row-group!important}
            .report-page .report-portrait-table tr {display:table-row!important;break-inside:avoid}
            .report-page .report-portrait-table th,.report-page .report-portrait-table td {
                display:table-cell!important;padding:7px 5px!important;border:1px solid #bbb!important;
                color:#222!important;background:#fff!important;font-size:9px!important;line-height:1.35!important;
                white-space:normal!important;overflow-wrap:anywhere!important;vertical-align:top!important;
            }
            .report-page .report-portrait-table th {background:#edf3fb!important;font-weight:700!important}
            .report-page .report-portrait-table th:nth-child(1) {width:7%}
            .report-page .report-portrait-table th:nth-child(2) {width:19%}
            .report-page .report-portrait-table th:nth-child(3),
            .report-page .report-portrait-table th:nth-child(4) {width:20%}
            .report-page .report-portrait-table th:nth-child(5) {width:19%}
            .report-page .report-portrait-table th:nth-child(6) {width:15%}
        }
    </style>
</head>
<body class="member-dashboard report-page">
<div class="dashboard-shell">
    <aside class="dashboard-sidebar" aria-label="Navigasi dashboard Admin">
        <a class="sidebar-brand" href="<?= site_url('admin/dashboard') ?>">
            <span class="sidebar-brand-mark">P</span>
            <span><strong>PARKIRKU</strong><small>UNIVERSITAS PANCASILA</small></span>
        </a>
        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="sidebar-nav">
            <a class="sidebar-link" href="<?= site_url('admin/dashboard') ?>"><span>⌂</span>Dasbor</a>
            <a class="sidebar-link" href="<?= site_url('admin/dashboard') ?>#kendaraan-masuk"><span>＋</span>Kendaraan Masuk</a>
            <a class="sidebar-link" href="<?= site_url('admin/dashboard') ?>#data-kendaraan"><span>▤</span>Data Kendaraan</a>
            <a class="sidebar-link" href="<?= site_url('admin/dashboard') ?>#pengajuan-civitas"><span>♙</span>Pengajuan Civitas</a>
            <a class="sidebar-link is-active" href="<?= site_url('admin/laporan') ?>"><span>◷</span>Laporan</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-label">TAUTAN CEPAT</div>
            <a class="sidebar-link" href="<?= base_url() ?>"><span>↗</span>Website PARKIRKU</a>
            <a class="sidebar-link" href="mailto:parkir@univpancasila.ac.id"><span>✉</span>Hubungi Bantuan</a>
            <div class="sidebar-copyright">© <?= date('Y') ?> PARKIRKU UP</div>
        </div>
    </aside>

    <main class="dashboard-main report-main">
        <header class="dashboard-topbar">
            <div class="topbar-heading">
                <span class="topbar-eyebrow">PORTAL ADMINISTRATOR</span>
                <h1>Laporan Parkir</h1>
            </div>
            <div class="topbar-actions">
                <span class="topbar-date"><?= date('d/m/Y') ?></span>
                <a class="logout-link" href="<?= site_url('admin/dashboard') ?>">Dashboard</a>
            </div>
        </header>

        <div class="report-heading">
            <div>
                <h2>Laporan Parkir Kendaraan</h2>
                <p>Riwayat dan rekapitulasi kendaraan di kawasan Kampus UP.</p>
            </div>
            <button onclick="window.print()" class="report-print-button no-print">🖨️ Cetak Laporan</button>
        </div>

        <section class="report-stats" aria-label="Ringkasan laporan">
            <article class="report-stat">
                <span class="report-stat-label">Total Data Kendaraan</span>
                <strong class="report-stat-value"><?= (int) ($statistik['total'] ?? 0) ?></strong>
            </article>
            <article class="report-stat">
                <span class="report-stat-label">Sedang Parkir</span>
                <strong class="report-stat-value green"><?= (int) ($statistik['parkir'] ?? 0) ?></strong>
            </article>
            <article class="report-stat">
                <span class="report-stat-label">Sudah Keluar</span>
                <strong class="report-stat-value red"><?= (int) ($statistik['keluar'] ?? 0) ?></strong>
            </article>
            <article class="report-stat">
                <span class="report-stat-label">Total Pendapatan</span>
                <strong class="report-stat-value blue"><?= $rupiah($statistik['pendapatan'] ?? 0) ?></strong>
            </article>
        </section>

        <section class="report-panel no-print">
            <h3>Filter Laporan</h3>
            <form action="<?= site_url('admin/laporan') ?>" method="get" class="report-filter">
                <div>
                    <label for="status-filter">Status Kendaraan</label>
                    <select id="status-filter" name="status">
                        <option value="Semua" <?= $filter === 'Semua' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Parkir" <?= $filter === 'Parkir' ? 'selected' : '' ?>>Sedang Parkir</option>
                        <option value="Keluar" <?= $filter === 'Keluar' ? 'selected' : '' ?>>Sudah Keluar</option>
                    </select>
                </div>
                <div class="report-filter-actions">
                    <button type="submit">Terapkan Filter</button>
                    <a href="<?= site_url('admin/laporan') ?>">Reset</a>
                </div>
            </form>
        </section>

        <section class="report-panel">
            <div class="report-table-head">
                <div>
                    <h3>Riwayat Kendaraan</h3>
                    <p>Filter aktif: <?= esc($filter) ?></p>
                </div>
                <span class="report-count"><?= count($kendaraan) ?> Data</span>
            </div>
            <div class="report-print-portrait">
                <table class="report-portrait-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kendaraan</th>
                            <th>Waktu Masuk</th>
                            <th>Waktu Keluar</th>
                            <th>Durasi / Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($kendaraan)): ?>
                        <tr><td colspan="6">Tidak ada data kendaraan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kendaraan as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= esc($item['plat']) ?></strong><br>
                                    <?= esc($item['tipe']) ?> · <?= esc($item['peran'] ?? 'Umum') ?>
                                </td>
                                <td><?= $tanggal($item['waktu_masuk']) ?><br><?= $jam($item['waktu_masuk']) ?></td>
                                <td><?= $tanggal($item['waktu_keluar'] ?? null) ?><br><?= $jam($item['waktu_keluar'] ?? null) ?></td>
                                <td><?= (int) ($item['durasi_jam'] ?? 0) ?> jam<br><strong><?= $rupiah($item['biaya'] ?? 0) ?></strong></td>
                                <td><?= esc($item['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>No.</th><th>Nomor Polisi</th><th>Tipe</th><th>Kategori</th>
                            <th>Tanggal Masuk</th><th>Jam Masuk</th><th>Tanggal Keluar</th>
                            <th>Jam Keluar</th><th>Durasi</th><th>Biaya</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($kendaraan)): ?>
                        <tr><td colspan="11" class="report-empty">Tidak ada data kendaraan.</td></tr>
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
                                <td><?= (int) ($item['durasi_jam'] ?? 0) ?> jam</td>
                                <td><strong><?= $rupiah($item['biaya'] ?? 0) ?></strong></td>
                                <td>
                                    <?php if ($item['status'] === 'Parkir'): ?>
                                        <span class="report-status parkir">Parkir</span>
                                    <?php else: ?>
                                        <span class="report-status keluar">Keluar</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="report-footer">PARKIRKU &copy; <?= date('Y') ?> Universitas Pancasila · PBW Kelompok 5</footer>
    </main>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
