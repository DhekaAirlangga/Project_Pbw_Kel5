<?php
helper(['form', 'url']);
$civitasEntry = ($authRole ?? null) === 'civitas' ? 'dashboard/civitas' : 'auth/civitas';
$mitraEntry = ($authRole ?? null) === 'mitra' ? 'dashboard/mitra' : 'auth/mitra';
$adminEntry = in_array($authRole ?? null, ['manager', 'faculty_admin'], true)
    ? 'dashboard/' . (($authRole ?? null) === 'manager' ? 'manager' : 'faculty-admin')
    : 'auth/admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Parkir Terintegrasi | Universitas Pancasila</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/Logo UP.png') ?>">
</head>
<body id="beranda">
<header class="navbar-wrapper">
    <div class="navbar-container">
        <a href="<?= site_url('/') ?>" class="brand-link" aria-label="Universitas Pancasila - Sistem Parkir">
            <img src="<?= base_url('assets/images/Navbar.png') ?>" alt="Universitas Pancasila" class="brand-navbar-img">
            <div class="brand-divider"></div>
            <div class="brand-text-block"><span class="brand-text-top">SISTEM PARKIR</span><span class="brand-text-main">UNIVERSITAS PANCASILA</span></div>
        </a>
        <button class="mobile-toggle" id="btn-mobile-nav" aria-label="Buka navigasi">☰</button>
        <nav class="nav-menu" id="nav-menu">
            <a href="#beranda" class="nav-link active">Beranda</a>
            <a href="#peraturan" class="nav-link">Peraturan</a>
            <a href="#pendaftaran" class="nav-link">Pendaftaran</a>
            <a href="#tarif" class="nav-link">Tarif</a>
            <a href="#faq" class="nav-link">FAQ</a>
            <?php if (!empty($authRole)): ?>
                <a href="<?= site_url('dashboard/' . ($authRole === 'faculty_admin' ? 'faculty-admin' : $authRole)) ?>" class="nav-link" style="color:var(--up-blue);font-weight:700;">Dashboard <?= esc(ucfirst(str_replace('_', ' ', $authRole))) ?></a>
            <?php endif; ?>
        </nav>
        <div class="nav-actions">
            <?php if (!empty($authRole)): ?>
                <a href="<?= site_url('dashboard/' . ($authRole === 'faculty_admin' ? 'faculty-admin' : $authRole)) ?>" class="btn btn-primary" style="padding:6px 14px;font-size:12.5px;">Buka Dashboard</a>
                <form action="<?= site_url('auth/logout') ?>" method="post" style="display:inline;margin:0"><?= csrf_field() ?><input type="hidden" name="role" value="<?= esc($authRole) ?>"><button type="submit" class="btn btn-outline" style="padding:6px 12px;font-size:12.5px;">Logout</button></form>
            <?php else: ?>
                <a href="<?= site_url('auth/admin') ?>" class="btn-nav-admin" title="Khusus Petugas Barrier Gate Parkir"><span>🛡️</span><span>Login Petugas / Admin</span></a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>
    <div style="max-width:1240px;margin:16px auto 0;padding:0 24px;">
        <?php if (!empty($pesanSukses)): ?><div class="alert-box success" role="status"><span>✓</span><div><?= esc($pesanSukses) ?></div></div><?php endif; ?>
        <?php if (!empty($pesanError)): ?><div class="alert-box danger" role="alert"><span>⚠</span><div><strong>Pemberitahuan:</strong><?php foreach ((array) $pesanError as $err): ?><div>• <?= esc($err) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    </div>
    <section class="hero-wrapper">
        <div class="hero-bg-organic-left" aria-hidden="true"></div><div class="hero-bg-organic-right" aria-hidden="true"></div>
        <div class="hero-container">
            <div class="hero-content">
                <div class="hero-badge-tag"><span>★</span><span>Sistem Parkir Universitas Pancasila</span></div>
                <h1 class="hero-title">Yuk, Berlangganan Parkir di <span>Universitas Pancasila</span></h1>
                <p class="hero-description">Bayar sekali nikmati layanan parkir gratis sampai dengan 6 (enam) bulan di lingkungan kampus Universitas Pancasila. Bebas antre karcis, aman dengan sensor RFID gate otomatis, dan terintegrasi kartu identitas kampus.</p>
                <div class="masuk-sistem-box">
                    <button type="button" class="btn-masuk-sistem" id="btn-toggle-masuk" aria-haspopup="true" aria-expanded="true"><span>Masuk ke Sistem</span><span class="caret-icon" id="caret-masuk">▼</span></button>
                    <div class="dropdown-role-menu" id="dropdown-role-menu">
                        <a href="<?= site_url($civitasEntry) ?>" class="dropdown-role-item"><span>🎓 Sebagai Dosen/Staf/Mahasiswa</span><span class="role-icon">→</span></a>
                        <a href="<?= site_url($mitraEntry) ?>" class="dropdown-role-item"><span>🏢 Sebagai Mitra</span><span class="role-icon">→</span></a>
                        <a href="<?= site_url($adminEntry) ?>" class="dropdown-role-item item-admin"><span>🛡️ Sebagai Admin / Petugas Parkir</span><span class="role-icon">🔐</span></a>
                    </div>
                    <?php if (!empty($authRole)): ?><div class="active-role-card"><div><span>Status Anda:</span><strong><?= esc($userData['nama'] ?? ucfirst($authRole)) ?></strong></div><a href="<?= site_url('dashboard/' . ($authRole === 'faculty_admin' ? 'faculty-admin' : $authRole)) ?>" class="btn-link-action">Buka Dashboard →</a></div><?php endif; ?>
                </div>
            </div>
            <div class="hero-visual"><div class="hero-image-wrapper"><img src="<?= base_url('assets/images/parking_hero.jpg') ?>" alt="Ilustrasi Area Parkir Kampus Universitas Pancasila" loading="eager"></div></div>
        </div>
    </section>
    <section class="section-wrapper bg-alt" id="peraturan"><div class="container-boxed">
        <div class="section-header"><span class="section-tag">Ketertiban Kampus</span><h2 class="section-title">Peraturan Parkir Universitas Pancasila</h2><p class="section-subtitle">Patuhi tata tertib berkendara dan parkir demi keselamatan dan keteraturan kawasan kampus UP.</p></div>
        <div class="cards-grid-4">
            <div class="info-card"><div class="info-card-icon">⚡</div><h3>Batas Kecepatan 20 km/jam</h3><p>Kendaraan bermotor wajib mematuhi batas kecepatan maksimal 20 km/jam di seluruh ruas jalan dalam kawasan kampus Universitas Pancasila.</p></div>
            <div class="info-card"><div class="info-card-icon">🪖</div><h3>Standar Keselamatan</h3><p>Wajib menggunakan helm berstandar SNI bagi pengendara roda dua dan sabuk pengaman bagi pengendara mobil saat memasuki gerbang.</p></div>
            <div class="info-card"><div class="info-card-icon">🅿️</div><h3>Parkir Sesuai Slot</h3><p>Parkir hanya pada kantong parkir fakultas yang disediakan. Dilarang parkir di bahu jalan lingkar kampus dan jalur evakuasi.</p></div>
            <div class="info-card"><div class="info-card-icon">💳</div><h3>Tap RFID / E-Pass Gate</h3><p>Gunakan kartu identitas civitas / stiker RFID resmi untuk membuka barrier gate otomatis di gerbang utama &amp; Srengseng Sawah.</p></div>
        </div>
    </div></section>
    <section class="section-wrapper" id="pendaftaran"><div class="container-boxed">
        <div class="section-header"><span class="section-tag">Alur Pengajuan</span><h2 class="section-title">Tahapan Pendaftaran Member Parkir</h2><p class="section-subtitle">Ikuti langkah mudah berikut untuk mengaktifkan stiker RFID dan bebas biaya parkir semesteran.</p></div>
        <div class="cards-grid-4">
            <div class="info-card"><div class="info-card-icon">1</div><h3>Pilih Kategori Member</h3><p>Pilih <a href="<?= site_url($civitasEntry) ?>">Civitas UP</a> atau <a href="<?= site_url($mitraEntry) ?>">Mitra Resmi</a>.</p></div>
            <div class="info-card"><div class="info-card-icon">2</div><h3>Lengkapi Data Diri</h3><p>Isikan identitas, fakultas, nomor polisi, dan tipe kendaraan (Motor / Mobil).</p></div>
            <div class="info-card"><div class="info-card-icon">3</div><h3>Aktivasi Otomatis</h3><p>Sistem menerbitkan Kartu Member Parkir Digital yang langsung tersimpan di sistem gerbang otomatis UP.</p></div>
            <div class="info-card"><div class="info-card-icon">4</div><h3>Ambil Stiker Fisik</h3><p>Tunjukkan kartu digital ke pos pelayanan parkir Gedung Rektorat UP untuk penempelan stiker RFID fisik kendaraan.</p></div>
        </div>
    </div></section>
    <section class="section-wrapper bg-alt" id="tarif"><div class="container-boxed">
        <div class="section-header"><span class="section-tag">Skema Tarif</span><h2 class="section-title">Pilihan Paket Langganan &amp; Tarif</h2><p class="section-subtitle">Tarif terjangkau bagi civitas akademika dan pengunjung kampus Universitas Pancasila.</p></div>
        <div class="cards-grid-3">
            <div class="pricing-card featured"><span class="pricing-badge">Civitas UP</span><h3>Mahasiswa, Dosen &amp; Staf</h3><div class="pricing-price">GRATIS</div><div class="pricing-period">Terintegrasi 1 Semester (6 Bulan)</div><ul class="pricing-features"><li>Akses barrier gate RFID bebas hambatan</li><li>Terintegrasi sistem KTM / Kartu Pegawai UP</li><li>Slot parkir resmi di gedung fakultas &amp; rektorat</li><li>Keamanan &amp; pengawasan kamera CCTV 24 jam</li></ul><a href="<?= site_url($civitasEntry) ?>" class="btn btn-primary">Login Civitas UP →</a></div>
            <div class="pricing-card"><span class="pricing-badge">Mitra Kampus</span><h3>Mitra &amp; Tenant Resmi UP</h3><div class="pricing-price">Rp 100.000</div><div class="pricing-period">Per Bulan / Kontrak Kerjasama</div><ul class="pricing-features"><li>Akses gate khusus vendor / tenant kantin UP</li><li>Slot khusus bongkar muat logistik kampus</li><li>Rekapitulasi transaksi bulanan transparan</li><li>Stiker resmi kendaraan operasional mitra</li></ul><a href="<?= site_url($mitraEntry) ?>" class="btn btn-outline">Login Mitra UP →</a></div>
            <div class="pricing-card"><span class="pricing-badge">Pengunjung Umum</span><h3>Tamu &amp; Pengunjung</h3><div class="pricing-price">Rp 2.000/jam</div><div class="pricing-period">Motor: Rp 2.000/jam • Mobil: Rp 5.000/jam</div><ul class="pricing-features"><li>Tiket karcis / barcode gerbang otomatis</li><li>Perhitungan durasi real-time per jam</li><li>Diskon 10% untuk durasi minimal 10 jam</li><li>Pembayaran tunai atau QRIS di gardu keluar</li></ul><a href="#peraturan" class="btn btn-secondary">Lihat Tata Tertib Parkir</a></div>
        </div>
    </div></section>
    <section class="section-wrapper" id="faq"><div class="container-boxed">
        <div class="section-header"><span class="section-tag">Bantuan</span><h2 class="section-title">Pertanyaan yang Sering Diajukan (FAQ)</h2><p class="section-subtitle">Pertanyaan umum seputar layanan parkir di Universitas Pancasila.</p></div>
        <div class="faq-list">
            <div class="faq-item open"><button type="button" class="faq-question"><span>Bagaimana cara mendaftar langganan parkir mahasiswa UP?</span><span class="faq-chevron">▲</span></button><div class="faq-answer">Buka halaman <a href="<?= site_url($civitasEntry) ?>">Login Civitas</a>. Jika belum memiliki akun, pilih "Buat akun baru".</div></div>
            <div class="faq-item"><button type="button" class="faq-question"><span>Apakah mahasiswa baru dikenakan biaya pendaftaran stiker?</span><span class="faq-chevron">▼</span></button><div class="faq-answer">Tidak. Layanan parkir civitas akademika di lingkungan Universitas Pancasila sudah terintegrasi gratis selama masa studi aktif.</div></div>
            <div class="faq-item"><button type="button" class="faq-question"><span>Bagaimana jika kartu atau stiker kendaraan rusak atau hilang?</span><span class="faq-chevron">▼</span></button><div class="faq-answer">Laporkan segera ke Sentra Pelayanan Parkir Gedung Rektorat UP untuk penggantian stiker baru.</div></div>
            <div class="faq-item"><button type="button" class="faq-question"><span>Bagaimana cara petugas mengakses Dashboard Operasional?</span><span class="faq-chevron">▼</span></button><div class="faq-answer">Buka <a href="<?= site_url($adminEntry) ?>">Halaman Login Petugas / Admin</a> untuk membuka sistem operasional parkir.</div></div>
        </div>
    </div></section>
</main>
<footer class="site-footer"><div class="footer-container">
    <div class="footer-col"><img src="<?= base_url('assets/images/Navbar.png') ?>" alt="Universitas Pancasila" style="height:48px;margin-bottom:16px;filter:brightness(0) invert(1);"><p>Sistem Informasi &amp; Manajemen Pengelolaan Parkir Berlangganan Universitas Pancasila.</p><p>Tugas Mata Kuliah Pemrograman Berbasis Web (PBW) · Kelompok 5</p></div>
    <div class="footer-col"><h4>Navigasi Layanan</h4><ul class="footer-links"><li><a href="#beranda">Beranda</a></li><li><a href="#peraturan">Peraturan &amp; Ketertiban</a></li><li><a href="#pendaftaran">Tahap Pendaftaran</a></li><li><a href="#tarif">Skema Paket &amp; Tarif</a></li><li><a href="#faq">Pusat Bantuan (FAQ)</a></li></ul></div>
    <div class="footer-col"><h4>Portal Masuk Pengguna UP</h4><ul class="footer-links"><li><a href="<?= site_url($civitasEntry) ?>">Portal Mahasiswa / Dosen / Staf</a></li><li><a href="<?= site_url($mitraEntry) ?>">Portal Mitra &amp; Tenant Kampus</a></li><li><a href="<?= site_url($adminEntry) ?>">Login Petugas &amp; Administrator</a></li><li><a href="<?= site_url('reports') ?>">Rekapitulasi Laporan Parkir</a></li><li><a href="<?= site_url('tools/tes_functions.php') ?>">Uji Verifikasi Fungsi</a></li></ul></div>
</div><div class="footer-bottom">PARKIRKU &copy; <?= date('Y') ?> Universitas Pancasila · PBW Kelompok 5</div></footer>
<script>
const toggle=document.getElementById('btn-toggle-masuk'),menu=document.getElementById('dropdown-role-menu');
if(toggle&&menu)toggle.addEventListener('click',e=>{e.stopPropagation();const hidden=menu.style.display==='none';menu.style.display=hidden?'block':'none';toggle.classList.toggle('is-open',hidden);});
document.querySelectorAll('.faq-question').forEach(btn=>btn.addEventListener('click',function(){const item=this.parentElement,open=item.classList.contains('open');document.querySelectorAll('.faq-item').forEach(i=>i.classList.remove('open'));document.querySelectorAll('.faq-chevron').forEach(c=>c.textContent='▼');if(!open){item.classList.add('open');this.querySelector('.faq-chevron').textContent='▲';}}));
const mobile=document.getElementById('btn-mobile-nav'),nav=document.getElementById('nav-menu');if(mobile&&nav)mobile.addEventListener('click',()=>nav.classList.toggle('is-active'));
</script>
</body>
</html>
