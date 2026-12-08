
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login & Registrasi Mitra | PARKIRKU</title>

    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }

        .auth-wrapper {
            flex: 1;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;

            background:
                linear-gradient(
                    rgba(9, 26, 62, 0.40),
                    rgba(9, 26, 62, 0.40)
                ),
                url("<?= base_url('assets/images/parking_hero.jpg') ?>")
                center/cover no-repeat;
        }

        .auth-card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.20);
        }

        .auth-header {
            background: #f3f7fd;
            border-bottom: 2px solid #e8f1fc;
            padding: 24px;
            text-align: center;
        }

        .auth-header img {
            height: 48px;
            width: auto;
            margin-bottom: 10px;
        }

        .auth-header h2 {
            font-size: 20px;
            font-weight: 800;
            color: #0049ad;
            margin: 0 0 7px;
        }

        .auth-header p {
            color: #64748b;
            font-size: 13px;
            margin: 0;
            line-height: 1.6;
        }

        .auth-body {
            padding: 26px;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #0049ad;
            box-shadow: 0 0 0 3px rgba(0, 73, 173, 0.10);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .password-input-wrap {
            position: relative;
        }

        .password-input-wrap input {
            padding-right: 45px;
        }

        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            cursor: pointer;
            color: #64748b;
            padding: 6px;
        }

        .password-toggle svg {
            width: 20px;
            height: 20px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .btn-full {
            width: 100%;
            min-height: 46px;
            padding: 12px;
            border: none;
            border-radius: 7px;
            background: #0049ad;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-full:hover {
            background: #00377f;
        }

        .auth-switch-btn {
            width: 100%;
            min-height: 42px;
            margin-top: 13px;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            color: #0049ad;
            font-weight: 700;
            cursor: pointer;
        }

        .auth-switch-btn:hover {
            background: #f3f7fd;
        }

        .alert-message {
            margin: 16px 26px 0;
            padding: 12px 14px;
            border-radius: 7px;
            font-size: 13px;
        }

        .alert-message.danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert-message.success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .site-footer {
            padding: 24px 15px !important;
            text-align: center;
            background: #091a3e;
            color: #94a3b8;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            .auth-wrapper {
                padding: 25px 14px;
            }

            .auth-body {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .navbar-container {
                padding: 10px 14px;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<header class="navbar-wrapper">
    <div class="navbar-container">

        <a href="<?= base_url('/') ?>" class="brand-link">

            <img
                src="<?= base_url('assets/images/Navbar.png') ?>"
                alt="Universitas Pancasila"
                class="brand-navbar-img"
            >

            <div class="brand-divider"></div>

            <div class="brand-text-block">
                <span class="brand-text-top">PORTAL MITRA KAMPUS</span>
                <span class="brand-text-main">UNIVERSITAS PANCASILA</span>
            </div>

        </a>

        <a href="<?= base_url('/') ?>" class="btn btn-outline">
            ← Kembali ke Beranda
        </a>

    </div>
</header>

<!-- AREA LOGIN -->
<main class="auth-wrapper">

    <div class="auth-card">

        <div class="auth-header">

            <img
                src="<?= base_url('assets/images/Logo UP.png') ?>"
                alt="Logo Universitas Pancasila"
            >

            <h2>Layanan Parkir Mitra & Tenant UP</h2>

            <p>
                Pendaftaran akses parkir vendor, rekanan resmi,
                dan tenant kampus
            </p>

        </div>

        <!-- PESAN ERROR -->
        <?php if (session()->getFlashdata('error')): ?>

            <div class="alert-message danger" role="alert">
                ⚠️ <?= esc(session()->getFlashdata('error')) ?>
            </div>

        <?php endif; ?>

        <!-- PESAN SUKSES -->
        <?php if (session()->getFlashdata('sukses')): ?>

            <div class="alert-message success" role="status">
                ✓ <?= esc(session()->getFlashdata('sukses')) ?>
            </div>

        <?php endif; ?>

        <div class="auth-body">

            <!-- REGISTRASI MITRA -->
            <div class="tab-content" id="pane-daftar">

                <form action="<?= base_url('login/mitra') ?>" method="post">

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="form_type"
                        value="register_mitra"
                    >

                    <div class="form-group">
                        <label for="mitra_nama">
                            Nama Perusahaan / Vendor / Tenant *
                        </label>

                        <input
                            type="text"
                            id="mitra_nama"
                            name="mitra_nama"
                            placeholder="Contoh: CV Rekanan Kuliner UP"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="mitra_pic">
                            Nama Penanggung Jawab (PIC) *
                        </label>

                        <input
                            type="text"
                            id="mitra_pic"
                            name="mitra_pic"
                            placeholder="Masukkan nama penanggung jawab"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="mitra_email">Email *</label>

                        <input
                            type="email"
                            id="mitra_email"
                            name="mitra_email"
                            maxlength="254"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="mitra_plat">
                                Nomor Polisi (Plat) *
                            </label>

                            <input
                                type="text"
                                id="mitra_plat"
                                name="mitra_plat"
                                placeholder="B 9012 UP"
                                maxlength="20"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="mitra_tipe">
                                Tipe Kendaraan
                            </label>

                            <select id="mitra_tipe" name="mitra_tipe">
                                <option value="Mobil">Mobil</option>
                                <option value="Motor">Motor</option>
                            </select>
                        </div>

                    </div>

                    <div class="form-group">
                        <label for="mitra_paket">
                            Pilihan Paket Langganan
                        </label>

                        <select id="mitra_paket" name="mitra_paket">
                            <option value="1 Bulan">
                                1 Bulan (Rp 100.000)
                            </option>

                            <option value="6 Bulan">
                                6 Bulan (Rp 500.000)
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mitra_password">Password *</label>

                        <div class="password-input-wrap">

                            <input
                                type="password"
                                id="mitra_password"
                                name="mitra_password"
                                placeholder="Buat password (min. 6 karakter)"
                                minlength="6"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle
                                aria-label="Tampilkan password"
                                aria-controls="mitra_password"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>

                        </div>
                    </div>

                    <button type="submit" class="btn-full">
                        Daftar & Aktifkan Member Mitra UP
                    </button>

                </form>

                <button
                    type="button"
                    class="auth-switch-btn"
                    id="btn-ke-login"
                >
                    Sudah punya akun? Login
                </button>

            </div>

            <!-- LOGIN MITRA -->
            <div class="tab-content active" id="pane-login">

                <form action="<?= base_url('login/mitra') ?>" method="post">

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="form_type"
                        value="login_mitra"
                    >

                    <div class="form-group">
                        <label for="mitra_login_id">ID Mitra *</label>

                        <input
                            type="text"
                            id="mitra_login_id"
                            name="mitra_login_id"
                            placeholder="Contoh: MTR-UP-123456"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="mitra_login_pass">Password *</label>

                        <div class="password-input-wrap">

                            <input
                                type="password"
                                id="mitra_login_pass"
                                name="mitra_login_pass"
                                placeholder="Password akun mitra"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                data-password-toggle
                                aria-label="Tampilkan password"
                                aria-controls="mitra_login_pass"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>

                        </div>
                    </div>

                    <button type="submit" class="btn-full">
                        Login ke Akun Mitra
                    </button>

                </form>

                <button
                    type="button"
                    class="auth-switch-btn"
                    id="btn-ke-daftar"
                >
                    Belum punya akun? Daftar sekarang
                </button>

            </div>

        </div>

    </div>

</main>

<!-- FOOTER -->
<footer class="site-footer">
    PARKIRKU &copy; <?= date('Y') ?>
    Universitas Pancasila &middot; PBW Kelompok 5
</footer>

<!-- JAVASCRIPT -->
<script>
    const btnKeDaftar = document.getElementById('btn-ke-daftar');
    const btnKeLogin = document.getElementById('btn-ke-login');

    const paneDaftar = document.getElementById('pane-daftar');
    const paneLogin = document.getElementById('pane-login');

    function tampilkanPane(paneAktif) {
        const tampilkanDaftar = paneAktif === paneDaftar;

        paneDaftar.classList.toggle('active', tampilkanDaftar);
        paneLogin.classList.toggle('active', !tampilkanDaftar);
    }

    btnKeDaftar.addEventListener('click', function () {
        tampilkanPane(paneDaftar);
    });

    btnKeLogin.addEventListener('click', function () {
        tampilkanPane(paneLogin);
    });

    // Tampilkan / sembunyikan password
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {

        button.addEventListener('click', function () {

            const input = document.getElementById(
                button.getAttribute('aria-controls')
            );

            const tampil = input.type === 'password';

            input.type = tampil ? 'text' : 'password';

            button.setAttribute(
                'aria-label',
                tampil ? 'Sembunyikan password' : 'Tampilkan password'
            );

        });

    });
</script>

</body>
</html>
