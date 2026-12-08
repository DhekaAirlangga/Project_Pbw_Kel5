
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Administrator | PARKIRKU</title>

    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/Logo UP.png') ?>">

    <style>
        /* Pengaturan dasar halaman */
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
        }

        /* Navbar */
        .navbar-wrapper {
            width: 100%;
            flex-shrink: 0;
        }

        .navbar-container {
            max-width: 1300px;
            width: 100%;
            margin: 0 auto;
            padding: 10px 24px;
        }

        /* Area login */
        .auth-wrapper {
            position: relative;
            flex: 1;
            width: 100%;
            min-height: 560px;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 55px 20px !important;

            background-color: #eaf2fc;
            background-image:
                linear-gradient(
                    rgba(9, 26, 62, 0.35),
                    rgba(9, 26, 62, 0.35)
                ),
                url("<?= base_url('assets/images/parking_hero.jpg') ?>");

            background-position: center;
            background-size: cover;
            background-repeat: no-repeat;
        }

        /* Kartu login */
        .auth-card {
            position: relative;
            z-index: 2;
            width: 100% !important;
            max-width: 440px !important;
            margin: 0 auto !important;

            background: #ffffff !important;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;

            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.20);
        }

        /* Header kartu */
        .auth-header {
            padding: 28px 24px;
            text-align: center;
            background: #f3f7fd;
            border-bottom: 2px solid #e8f1fc;
        }

        .admin-badge-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 14px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 50%;
            background: #e8f1fc;
            color: #0049ad;
            border: 1px solid #cbdcf4;

            font-size: 30px;
        }

        .auth-header h2 {
            margin: 0 0 7px;
            color: #0049ad;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.4;
        }

        .auth-header p {
            margin: 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        /* Form */
        .auth-body {
            padding: 28px;
        }

        .auth-body .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-bottom: 20px;
        }

        .auth-body .form-group label {
            color: #334155;
            font-size: 13px;
            font-weight: 700;
        }

        .auth-body .form-group input {
            width: 100%;
            min-height: 45px;
            padding: 11px 13px;

            border: 1px solid #cbd5e1;
            border-radius: 7px;

            background: #ffffff;
            color: #0f172a;
            font-size: 14px;

            outline: none;
            transition: 0.2s ease;
        }

        .auth-body .form-group input:focus {
            border-color: #0049ad;
            box-shadow: 0 0 0 3px rgba(0, 73, 173, 0.12);
        }

        /* Tombol tampilkan password */
        .password-input-wrap {
            position: relative;
            width: 100%;
        }

        .password-input-wrap input {
            padding-right: 48px !important;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 9px;
            transform: translateY(-50%);

            width: 32px;
            height: 32px;
            padding: 6px;

            display: flex;
            align-items: center;
            justify-content: center;

            border: none;
            border-radius: 50%;
            background: transparent;
            color: #64748b;
            cursor: pointer;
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

        /* Tombol login */
        .auth-body .btn-primary {
            width: 100%;
            min-height: 46px;
            padding: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            border: none;
            border-radius: 7px;

            background: #0049ad;
            color: #ffffff;

            font-size: 14px;
            font-weight: 700;
            cursor: pointer;

            transition: background 0.2s ease;
        }

        .auth-body .btn-primary:hover {
            background: #00377f;
        }

        /* Notifikasi */
        .auth-alert {
            margin: 18px 26px 0;
            padding: 12px 14px;
            border-radius: 7px;
            font-size: 13px;
        }

        .auth-alert.danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .auth-alert.success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        /* Footer */
        .site-footer {
            width: 100%;
            flex-shrink: 0;
            padding: 24px 15px !important;
            text-align: center;
            background: #091a3e;
            color: #94a3b8;
            font-size: 12.5px;
        }

        /* Responsif */
        @media (max-width: 600px) {
            .navbar-container {
                padding: 10px 14px;
                flex-wrap: wrap;
            }

            .brand-navbar-img {
                height: 38px;
            }

            .brand-text-main {
                font-size: 12px;
            }

            .navbar-container > .btn {
                font-size: 11px;
                padding: 7px 10px;
            }

            .auth-wrapper {
                min-height: 520px;
                padding: 35px 16px !important;
            }

            .auth-card {
                max-width: 100% !important;
            }

            .auth-header {
                padding: 24px 18px;
            }

            .auth-body {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

    <!-- Navbar -->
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
                    <span class="brand-text-top">PORTAL PETUGAS</span>
                    <span class="brand-text-main">
                        UNIVERSITAS PANCASILA
                    </span>
                </div>

            </a>

            <a href="<?= base_url('/') ?>" class="btn btn-outline">
                ← Kembali ke Beranda
            </a>

        </div>
    </header>

    <!-- Area Login -->
    <main class="auth-wrapper">

        <div class="auth-card">

            <!-- Header Login -->
            <div class="auth-header">

                <div class="admin-badge-icon">
                    🛡️
                </div>

                <h2>Login Petugas & Administrator</h2>

                <p>
                    Akses khusus pengelolaan operasional
                    barrier gate parkir UP
                </p>

            </div>

            <!-- Pesan Error -->
            <?php if (session()->getFlashdata('error')): ?>

                <div class="auth-alert danger" role="alert">
                    ⚠️ <?= esc(session()->getFlashdata('error')) ?>
                </div>

            <?php endif; ?>

            <!-- Pesan Sukses -->
            <?php if (session()->getFlashdata('sukses')): ?>

                <div class="auth-alert success" role="alert">
                    <?= esc(session()->getFlashdata('sukses')) ?>
                </div>

            <?php endif; ?>

            <!-- Form Login -->
            <div class="auth-body">

                <form action="<?= base_url('login/admin') ?>" method="post">

                    <?= csrf_field() ?>

                    <div class="form-group">

                        <label for="admin_username">
                            Username Petugas
                        </label>

                        <input
                            type="text"
                            id="admin_username"
                            name="admin_username"
                            placeholder="Masukkan username admin"
                            autocomplete="username"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="admin_password">
                            Password
                        </label>

                        <div class="password-input-wrap">

                            <input
                                type="password"
                                id="admin_password"
                                name="admin_password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="togglePassword"
                                aria-label="Tampilkan password"
                            >

                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                            </button>

                        </div>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Masuk ke Dashboard Operasional
                    </button>

                </form>

            </div>

        </div>

    </main>

    <!-- Footer -->
    <footer class="site-footer">

        PARKIRKU &copy; <?= date('Y') ?>
        Universitas Pancasila &middot; PBW Kelompok 5

    </footer>

    <!-- JavaScript Password -->
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('admin_password');

        togglePassword.addEventListener('click', function () {

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            this.setAttribute(
                'aria-label',
                isPassword ? 'Sembunyikan password' : 'Tampilkan password'
            );

        });
    </script>

</body>
</html>
