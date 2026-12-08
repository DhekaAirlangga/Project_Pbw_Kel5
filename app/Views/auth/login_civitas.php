
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Civitas | PARKIRKU</title>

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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
            background:
                linear-gradient(rgba(9,26,62,.40), rgba(9,26,62,.40)),
                url("<?= base_url('assets/images/parking_hero.jpg') ?>")
                center/cover no-repeat;
        }

        .auth-card {
            width: 100%;
            max-width: 540px;
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,.20);
        }

        .auth-header {
            text-align: center;
            padding: 24px;
            background: #f3f7fd;
            border-bottom: 2px solid #e8f1fc;
        }

        .auth-header img {
            height: 48px;
            margin-bottom: 10px;
        }

        .auth-header h2 {
            color: #0049ad;
            font-size: 20px;
            margin: 0 0 6px;
        }

        .auth-header p {
            color: #64748b;
            font-size: 13px;
            margin: 0;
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
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 700;
            color: #334155;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            min-height: 43px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #0049ad;
            box-shadow: 0 0 0 3px rgba(0,73,173,.10);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .btn-full {
            width: 100%;
            min-height: 44px;
            margin-top: 5px;
            border: none;
            border-radius: 7px;
            background: #0049ad;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-full:hover {
            background: #00377f;
        }

        .auth-switch-btn {
            width: 100%;
            margin-top: 14px;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            color: #0049ad;
            font-weight: 700;
            cursor: pointer;
        }

        .auth-switch-btn:hover {
            background: #f3f7fd;
        }

        .alert-message {
            margin: 16px 26px 0;
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .site-footer {
            padding: 24px 15px !important;
            text-align: center;
            background: #091a3e;
            color: #94a3b8;
            font-size: 12px;
        }

        @media(max-width: 550px) {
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
        }
    </style>
</head>

<body>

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
                <span class="brand-text-top">PORTAL CIVITAS</span>
                <span class="brand-text-main">UNIVERSITAS PANCASILA</span>
            </div>
        </a>

        <a href="<?= base_url('/') ?>" class="btn btn-outline">
            ← Kembali ke Beranda
        </a>

    </div>
</header>

<main class="auth-wrapper">

    <div class="auth-card">

        <div class="auth-header">
            <img
                src="<?= base_url('assets/images/Logo UP.png') ?>"
                alt="Logo UP"
            >

            <h2>Layanan Parkir Civitas Akademika</h2>

            <p>
                Pendaftaran akses member mahasiswa, dosen,
                dan staf Universitas Pancasila
            </p>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert-message">
                ⚠️ <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('sukses')): ?>
            <div class="alert-message"
                 style="background:#f0fdf4;color:#166534;border-color:#bbf7d0;">
                ✓ <?= esc(session()->getFlashdata('sukses')) ?>
            </div>
        <?php endif; ?>

        <div class="auth-body">

            <!-- TAB REGISTRASI -->
            <div class="tab-content" id="pane-daftar">

                <form action="<?= base_url('login/civitas') ?>" method="post">

                    <?= csrf_field() ?>

                    <input type="hidden" name="form_type" value="register_civitas">

                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="civitas_nama"
                               placeholder="Masukkan nama lengkap" required>
                    </div>

                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="civitas_email"
                               maxlength="254"
                               placeholder="nama@email.com" required>
                    </div>

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Status Peran</label>
                            <select name="civitas_peran" id="civitas_peran">
                                <option value="Mahasiswa">Mahasiswa</option>
                                <option value="Dosen">Dosen</option>
                                <option value="Tenaga Kependidikan">
                                    Tenaga Kependidikan
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>NPM / NIP *</label>
                            <input type="text" name="civitas_npm"
                                   placeholder="Nomor identitas" required>
                        </div>

                    </div>

                    <div class="form-group">
                        <label>Fakultas / Unit Kerja</label>
                        <select name="civitas_fakultas">
                            <option>Fakultas Teknik</option>
                            <option>Fakultas Farmasi</option>
                            <option>Fakultas Hukum</option>
                            <option>Fakultas Ekonomi & Bisnis</option>
                            <option>Fakultas Psikologi</option>
                            <option>Fakultas Ilmu Komunikasi</option>
                            <option>Fakultas Pariwisata</option>
                            <option>Sekolah Pascasarjana</option>
                        </select>
                    </div>

                    <div class="form-grid" id="student-study-fields">

                        <div class="form-group">
                            <label>Jenjang Pendidikan *</label>
                            <select name="civitas_jenjang" id="civitas_jenjang">
                                <option value="">Pilih jenjang</option>
                                <option value="S1">S1</option>
                                <option value="D3">D3</option>
                                <option value="D4">D4</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Program Studi *</label>
                            <input type="text" name="civitas_program_studi"
                                   id="civitas_program_studi"
                                   placeholder="Contoh: Teknik Informatika">
                        </div>

                    </div>

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Nomor Polisi (Plat) *</label>
                            <input type="text" name="civitas_plat"
                                   placeholder="B 1234 UP" required>
                        </div>

                        <div class="form-group">
                            <label>Tipe Kendaraan</label>
                            <select name="civitas_tipe">
                                <option value="Mobil">Mobil</option>
                                <option value="Motor">Motor</option>
                            </select>
                        </div>

                    </div>

                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="civitas_password"
                               minlength="6"
                               placeholder="Minimal 6 karakter" required>
                    </div>

                    <button type="submit" class="btn-full">
                        Daftar & Terbitkan Kartu Parkir UP
                    </button>

                </form>

                <button type="button" class="auth-switch-btn"
                        id="btn-ke-login">
                    Sudah punya akun? Login
                </button>

            </div>

            <!-- TAB LOGIN -->
            <div class="tab-content active" id="pane-login">

                <form action="<?= base_url('login/civitas') ?>" method="post">

                    <?= csrf_field() ?>

                    <input type="hidden" name="form_type" value="login_civitas">

                    <div class="form-group">
                        <label>NPM / NIP / NIDN *</label>
                        <input
                            type="text"
                            name="civitas_login_npm"
                            placeholder="Masukkan nomor identitas kampus"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Password *</label>
                        <input
                            type="password"
                            name="civitas_login_pass"
                            placeholder="Password akun"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-full">
                        Login ke Akun Civitas
                    </button>

                </form>

                <button type="button" class="auth-switch-btn"
                        id="btn-ke-daftar">
                    Belum punya akun? Daftar sekarang
                </button>

            </div>

        </div>

    </div>

</main>

<footer class="site-footer">
    PARKIRKU &copy; <?= date('Y') ?>
    Universitas Pancasila &middot; PBW Kelompok 5
</footer>

<script>
    const paneDaftar = document.getElementById('pane-daftar');
    const paneLogin = document.getElementById('pane-login');

    document.getElementById('btn-ke-daftar').addEventListener('click', () => {
        paneLogin.classList.remove('active');
        paneDaftar.classList.add('active');
    });

    document.getElementById('btn-ke-login').addEventListener('click', () => {
        paneDaftar.classList.remove('active');
        paneLogin.classList.add('active');
    });

    const peran = document.getElementById('civitas_peran');
    const studentFields = document.getElementById('student-study-fields');
    const jenjang = document.getElementById('civitas_jenjang');
    const programStudi = document.getElementById('civitas_program_studi');

    function updateStudentFields() {
        const isMahasiswa = peran.value === 'Mahasiswa';

        studentFields.style.display = isMahasiswa ? 'grid' : 'none';
        jenjang.required = isMahasiswa;
        programStudi.required = isMahasiswa;
    }

    peran.addEventListener('change', updateStudentFields);
    updateStudentFields();
</script>

</body>
</html>
