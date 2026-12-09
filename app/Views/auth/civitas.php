<?php helper(['form', 'url']); ?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Login &amp; Registrasi Civitas | Universitas Pancasila</title><link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>"><link rel="icon" type="image/png" href="<?= base_url('assets/images/Logo UP.png') ?>">
<style>.auth-wrapper{min-height:calc(100vh - 140px);display:flex;align-items:center;justify-content:center;padding:40px 20px}.auth-card{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-lg);width:100%;max-width:520px;overflow:hidden}.auth-header{background:var(--up-blue-subtle);border-bottom:2px solid var(--up-blue-light);padding:24px;text-align:center}.auth-header img{height:48px;margin-bottom:10px}.auth-header h2{font-size:20px;font-weight:800;color:var(--up-blue)}.auth-header p{color:var(--muted);font-size:13.5px;margin-top:4px}.auth-body{padding:26px}.tab-content{display:none}.tab-content.active{display:block}</style></head>
<body>
<header class="navbar-wrapper"><div class="navbar-container"><a href="<?= site_url('/') ?>" class="brand-link"><img src="<?= base_url('assets/images/Navbar.png') ?>" alt="Universitas Pancasila" class="brand-navbar-img"><div class="brand-divider"></div><div class="brand-text-block"><span class="brand-text-top">PORTAL CIVITAS</span><span class="brand-text-main">UNIVERSITAS PANCASILA</span></div></a><a href="<?= site_url('/') ?>?beranda=1" class="btn btn-outline" style="font-size:13px;padding:6px 14px;">← Kembali ke Beranda</a></div></header>
<main class="auth-wrapper"><div class="auth-card">
    <div class="auth-header"><img src="<?= base_url('assets/images/Logo UP.png') ?>" alt="Logo UP"><h2>Layanan Parkir Civitas Akademika</h2><p>Pendaftaran akses member mahasiswa, dosen, dan staf UP</p></div>
    <?php if (!empty($pesanError)): ?><div style="padding:16px 26px 0"><div class="alert-box danger" role="alert"><?php foreach ((array) $pesanError as $error): ?><div>• <?= esc($error) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    <?php if (!empty($pesanSukses)): ?><div style="padding:16px 26px 0"><div class="alert-box success" role="status"><?= esc($pesanSukses) ?></div></div><?php endif; ?>
    <div class="auth-body">
        <div class="tab-content<?= !empty($showRegister) ? ' active' : '' ?>" id="pane-daftar">
            <form action="<?= site_url('auth/civitas') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="form_type" value="register_civitas">
                <div class="form-group" style="margin-bottom:14px"><label for="civitas_nama">Nama Lengkap *</label><input type="text" id="civitas_nama" name="civitas_nama" value="<?= esc(old('civitas_nama')) ?>" required></div>
                <div class="form-group" style="margin-bottom:14px"><label for="civitas_email">Email *</label><input type="email" id="civitas_email" name="civitas_email" maxlength="254" value="<?= esc(old('civitas_email')) ?>" autocomplete="email" required></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px"><div class="form-group"><label for="civitas_peran">Status Peran</label><select id="civitas_peran" name="civitas_peran"><option>Mahasiswa</option><option>Dosen</option><option>Tenaga Kependidikan</option></select></div><div class="form-group"><label for="civitas_npm">NPM / NIP *</label><input type="text" id="civitas_npm" name="civitas_npm" value="<?= esc(old('civitas_npm')) ?>" required></div></div>
                <div class="form-group" style="margin-bottom:14px"><label for="civitas_fakultas">Fakultas / Unit Kerja</label><select id="civitas_fakultas" name="civitas_fakultas"><?php foreach (['Fakultas Teknik','Fakultas Farmasi','Fakultas Hukum','Fakultas Ekonomi & Bisnis','Fakultas Psikologi','Fakultas Ilmu Komunikasi','Fakultas Pariwisata','Sekolah Pascasarjana'] as $faculty): ?><option><?= esc($faculty) ?></option><?php endforeach; ?></select></div>
                <div id="student-study-fields" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px"><div class="form-group"><label for="civitas_jenjang">Jenjang Pendidikan *</label><select id="civitas_jenjang" name="civitas_jenjang"><option value="">Pilih jenjang</option><option>S1</option><option>D3</option><option>D4</option></select></div><div class="form-group"><label for="civitas_program_studi">Program Studi *</label><input type="text" id="civitas_program_studi" name="civitas_program_studi" maxlength="150"></div></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px"><div class="form-group"><label for="civitas_plat">Nomor Polisi (Plat) *</label><input type="text" id="civitas_plat" name="civitas_plat" required></div><div class="form-group"><label for="civitas_tipe">Tipe Kendaraan</label><select id="civitas_tipe" name="civitas_tipe"><option>Mobil</option><option>Motor</option></select></div></div>
                <div class="form-group" style="margin-bottom:20px"><label for="civitas_password">Password *</label><input type="password" id="civitas_password" name="civitas_password" minlength="6" required></div>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:12px">Daftar &amp; Terbitkan Kartu Parkir UP</button>
            </form><button type="button" class="btn btn-outline auth-switch-btn" id="btn-ke-login" aria-controls="pane-login">Sudah punya akun? Login</button>
        </div>
        <div class="tab-content<?= empty($showRegister) ? ' active' : '' ?>" id="pane-login">
            <form action="<?= site_url('auth/civitas') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="form_type" value="login_civitas">
                <div class="form-group" style="margin-bottom:14px"><label for="civitas_login_npm">NPM / NIP / NIDN *</label><input type="text" id="civitas_login_npm" name="civitas_login_npm" autocomplete="username" required></div>
                <div class="form-group" style="margin-bottom:20px"><label for="civitas_login_pass">Password *</label><input type="password" id="civitas_login_pass" name="civitas_login_pass" autocomplete="current-password" required></div>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:12px">Login</button>
            </form><button type="button" class="btn btn-outline auth-switch-btn" id="btn-ke-daftar" aria-controls="pane-daftar">Buat akun baru</button>
        </div>
    </div>
</div></main>
<footer class="site-footer" style="padding:25px;text-align:center">PARKIRKU &copy; <?= date('Y') ?> Universitas Pancasila · PBW Kelompok 5</footer>
<script>
const register=document.getElementById('pane-daftar'),login=document.getElementById('pane-login');
document.getElementById('btn-ke-login').addEventListener('click',()=>{register.classList.remove('active');login.classList.add('active')});
document.getElementById('btn-ke-daftar').addEventListener('click',()=>{login.classList.remove('active');register.classList.add('active')});
const role=document.getElementById('civitas_peran'),fields=document.getElementById('student-study-fields'),level=document.getElementById('civitas_jenjang'),study=document.getElementById('civitas_program_studi');
function toggleStudentFields(){const active=role.value==='Mahasiswa';fields.style.display=active?'grid':'none';level.required=active;study.required=active}
role.addEventListener('change',toggleStudentFields);toggleStudentFields();
document.querySelectorAll('input[type="password"]').forEach(input=>{
    const wrapper=document.createElement('div');wrapper.className='password-input-wrap';
    input.parentNode.insertBefore(wrapper,input);wrapper.appendChild(input);
    const button=document.createElement('button');button.type='button';button.className='password-toggle';
    button.setAttribute('aria-label','Tampilkan password');button.setAttribute('aria-pressed','false');
    button.setAttribute('aria-controls',input.id);
    button.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    button.addEventListener('click',()=>{const show=input.type==='password';input.type=show?'text':'password';button.setAttribute('aria-pressed',String(show));button.setAttribute('aria-label',show?'Sembunyikan password':'Tampilkan password')});
    wrapper.appendChild(button);
});
</script></body></html>
