<?php

namespace App\Controllers;

use App\Models\UserAdminModel;

class Auth extends BaseController
{
    public function loginAdmin()
    {
        if (session()->get('auth_role') === 'admin') {
            return redirect()->to('/admin/dashboard');
        }

       if ($this->request->getMethod(true) === 'POST')  {
            $username = trim($this->request->getPost('admin_username') ?? '');
            $password = $this->request->getPost('admin_password') ?? '';

            if ($username === '' || $password === '') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Username dan password admin wajib diisi.');
            }

            $adminModel = new UserAdminModel();

            $user = $adminModel
                ->where('username', $username)
                ->first();

            if (!$user || !password_verify($password, $user['password'])) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Username atau password salah.');
            }

            session()->regenerate();

            session()->set([
                'auth_role' => 'admin',
                'user_data' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'nama' => $user['nama'],
                    'role' => $user['role'],
                ],
            ]);

            return redirect()->to('/admin/dashboard')
                ->with('sukses', 'Selamat bertugas! Dashboard Operasional Parkir UP terbuka.');
        }

        return view('auth/login_admin');
    }



public function loginCivitas()
{
    if (session()->get('auth_role') === 'civitas') {
        return redirect()->to('/civitas/dashboard');
    }

    // Perbaikan: gunakan POST huruf kapital
    if ($this->request->getMethod(true) === 'POST') {

        $formType = $this->request->getPost('form_type');
        $civitasModel = new \App\Models\UserCivitasModel();

        // =====================================
        // REGISTRASI CIVITAS
        // =====================================
        if ($formType === 'register_civitas') {

            $nama = trim($this->request->getPost('civitas_nama') ?? '');
            $email = trim($this->request->getPost('civitas_email') ?? '');
            $npm = trim($this->request->getPost('civitas_npm') ?? '');
            $password = $this->request->getPost('civitas_password') ?? '';
            $peran = trim($this->request->getPost('civitas_peran') ?? 'Mahasiswa');
            $fakultas = trim($this->request->getPost('civitas_fakultas') ?? '');
            $jenjang = trim($this->request->getPost('civitas_jenjang') ?? '');
            $programStudi = trim($this->request->getPost('civitas_program_studi') ?? '');

            $platInput = strtoupper(trim($this->request->getPost('civitas_plat') ?? ''));
            $plat = preg_replace('/[^A-Z0-9]/', '', $platInput);

            if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{1,3})$/', $plat, $match)) {
                $plat = $match[1] . ' ' . $match[2] . ' ' . $match[3];
            }

            $tipe = trim($this->request->getPost('civitas_tipe') ?? 'Mobil');

            $daftarPeran = [
                'Mahasiswa',
                'Dosen',
                'Tenaga Kependidikan'
            ];

            $daftarFakultas = [
                'Fakultas Teknik',
                'Fakultas Farmasi',
                'Fakultas Hukum',
                'Fakultas Ekonomi & Bisnis',
                'Fakultas Psikologi',
                'Fakultas Ilmu Komunikasi',
                'Fakultas Pariwisata',
                'Sekolah Pascasarjana',
            ];

            // Validasi data wajib
            if (
                $nama === '' ||
                $email === '' ||
                $npm === '' ||
                $password === '' ||
                $plat === ''
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Semua kolom bertanda bintang (*) wajib diisi.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Alamat email tidak valid.');
            }

            if (
                $peran === 'Mahasiswa' &&
                ($programStudi === '' || !in_array($jenjang, ['S1', 'D3', 'D4'], true))
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Mahasiswa wajib mengisi program studi dan jenjang pendidikan.');
            }

            if (strlen($password) < 6) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Password minimal 6 karakter.');
            }

            if (
                strlen($plat) < 4 ||
                strlen($plat) > 11 ||
                !preg_match('/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/', $plat)
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Format plat nomor tidak valid. Contoh: B 1234 UP.');
            }

            if (
                !in_array($peran, $daftarPeran, true) ||
                !in_array($fakultas, $daftarFakultas, true) ||
                !in_array($tipe, ['Mobil', 'Motor'], true)
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Data peran, fakultas, atau tipe kendaraan tidak valid.');
            }

            // Periksa NPM dan email duplikat
            $sudahAda = $civitasModel
                ->groupStart()
                    ->where('npm', $npm)
                    ->orWhere('email', $email)
                ->groupEnd()
                ->first();

            if ($sudahAda) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'NPM/NIP atau email sudah terdaftar. Silakan login.');
            }

            // Data yang akan disimpan
            $data = [
                'nama' => $nama,
                'email' => $email,
                'npm' => $npm,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'peran' => $peran,
                'fakultas' => $fakultas,
                'jenjang' => $peran === 'Mahasiswa' ? $jenjang : null,
                'program_studi' => $peran === 'Mahasiswa' ? $programStudi : null,
                'plat' => $plat,
                'tipe' => $tipe,
                'berlaku' => '1 Semester (6 Bulan)',
            ];

            // Simpan ke database
            $insert = $civitasModel->insert($data);

            if ($insert === false) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Gagal menyimpan data: ' .
                        implode(', ', $civitasModel->errors()));
            }

            $user = $civitasModel->find($civitasModel->getInsertID());

            if (!$user) {
                return redirect()->back()
                    ->with('error', 'Data tersimpan, tetapi data akun gagal dibaca.');
            }

            // Buat session civitas
            session()->regenerate();

            session()->set([
                'auth_role' => 'civitas',
                'user_data' => [
                    'nama' => $user['nama'],
                    'email' => $user['email'],
                    'foto_profil' => $user['foto_profil'] ?? null,
                    'npm' => $user['npm'],
                    'peran' => $user['peran'],
                    'fakultas' => $user['fakultas'],
                    'jenjang' => $user['jenjang'] ?? '',
                    'program_studi' => $user['program_studi'] ?? '',
                    'plat' => $user['plat'],
                    'tipe' => $user['tipe'],
                    'berlaku' => $user['berlaku'],
                ],
            ]);

            return redirect()->to('/civitas/dashboard')
                ->with('sukses', "Pendaftaran member {$nama} berhasil! Kartu E-Parking Pass UP Anda telah aktif.");
        }

        // =====================================
        // LOGIN CIVITAS
        // =====================================
        elseif ($formType === 'login_civitas') {

            $npm = trim($this->request->getPost('civitas_login_npm') ?? '');
            $password = $this->request->getPost('civitas_login_pass') ?? '';

            if ($npm === '' || $password === '') {
                return redirect()->back()
                    ->with('error', 'NPM/NIP dan password wajib diisi.');
            }

            $user = $civitasModel
                ->where('npm', $npm)
                ->first();

            if (!$user || !password_verify($password, $user['password'])) {
                return redirect()->back()
                    ->with('error', 'NPM/NIP atau password salah.');
            }

            session()->regenerate();

            session()->set([
                'auth_role' => 'civitas',
                'user_data' => [
                    'id' => $user['id'],
                    'nama' => $user['nama'],
                    'email' => $user['email'] ?? '',
                    'foto_profil' => $user['foto_profil'] ?? null,
                    'npm' => $user['npm'],
                    'peran' => $user['peran'],
                    'fakultas' => $user['fakultas'],
                    'jenjang' => $user['jenjang'] ?? '',
                    'program_studi' => $user['program_studi'] ?? '',
                    'plat' => $user['plat'],
                    'tipe' => $user['tipe'],
                    'berlaku' => $user['berlaku'],
                ],
            ]);

            return redirect()->to('/civitas/dashboard')
                ->with('sukses', 'Berhasil login ke Akun Member Civitas UP.');
        }
    }

    return view('auth/login_civitas');
}

public function loginMitra()
{
    if (session()->get('auth_role') === 'mitra') {
        return redirect()->to('/mitra/dashboard');
    }

    if ($this->request->getMethod(true) === 'POST') {

        $formType = $this->request->getPost('form_type');
        $mitraModel = new \App\Models\UserMitraModel();

        // =====================================
        // REGISTRASI MITRA
        // =====================================
        if ($formType === 'register_mitra') {

            $namaUsaha = trim($this->request->getPost('mitra_nama') ?? '');
            $pic = trim($this->request->getPost('mitra_pic') ?? '');
            $email = trim($this->request->getPost('mitra_email') ?? '');
            $platInput = strtoupper(trim($this->request->getPost('mitra_plat') ?? ''));
            $platBersih = preg_replace('/[^A-Z0-9]/', '', $platInput);

            if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{1,3})$/', $platBersih, $match)) {
                $plat = $match[1] . ' ' . $match[2] . ' ' . $match[3];
            } else {
                $plat = $platBersih;
            }

            $tipe = trim($this->request->getPost('mitra_tipe') ?? 'Mobil');
            $paket = trim($this->request->getPost('mitra_paket') ?? '1 Bulan');
            $password = $this->request->getPost('mitra_password') ?? '';

            // Validasi kolom wajib
            if (
                $namaUsaha === '' ||
                $pic === '' ||
                $email === '' ||
                $plat === '' ||
                $password === ''
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Semua kolom bertanda bintang (*) wajib diisi.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Alamat email tidak valid.');
            }

            if (strlen($password) < 6) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Password minimal 6 karakter.');
            }

            if (
                strlen($plat) < 4 ||
                strlen($plat) > 11 ||
                !preg_match('/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/', $plat)
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Format plat nomor tidak valid. Contoh: B 9012 UP.');
            }

            if (
                !in_array($tipe, ['Mobil', 'Motor'], true) ||
                !in_array($paket, ['1 Bulan', '6 Bulan'], true)
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Pilihan tipe kendaraan atau paket tidak valid.');
            }

            // Periksa email yang sudah terdaftar
            $emailCheck = $mitraModel
                ->where('email', $email)
                ->first();

            if ($emailCheck) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Email tersebut sudah terdaftar. Silakan login atau gunakan email lain.');
            }

            // Buat ID Mitra secara otomatis
            do {
                $idMitra = 'MTR-UP-' . random_int(100000, 999999);

                $idCheck = $mitraModel
                    ->where('id_mitra', $idMitra)
                    ->first();

            } while ($idCheck);

            $masaBerlaku = $paket . ' (Aktif)';

            // Simpan data Mitra
            $mitraModel->insert([
                'id_mitra' => $idMitra,
                'nama' => $namaUsaha,
                'pic' => $pic,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'plat' => $plat,
                'tipe' => $tipe,
                'berlaku' => $masaBerlaku,
            ]);

            // Ambil data yang baru disimpan
            $user = $mitraModel->find($mitraModel->getInsertID());

            session()->regenerate();

            session()->set([
                'auth_role' => 'mitra',
                'user_data' => [
                     'id' => $user['id'],
                    'nama' => $user['nama'],
                    'email' => $user['email'],
                    'foto_profil' => null,
                    'id_mitra' => $user['id_mitra'],
                    'pic' => $user['pic'],
                    'peran' => 'Mitra Kampus',
                    'plat' => $user['plat'],
                    'tipe' => $user['tipe'],
                    'berlaku' => $user['berlaku'],
                ],
            ]);
            return redirect()->to('/login/mitra')
    ->with('sukses', "Pendaftaran berhasil! ID Mitra Anda: {$idMitra}. Simpan ID dan password untuk login.");
        }

        // =====================================
        // LOGIN MITRA
        // =====================================
        elseif ($formType === 'login_mitra') {

            $idMitra = trim($this->request->getPost('mitra_login_id') ?? '');
            $password = $this->request->getPost('mitra_login_pass') ?? '';

            if ($idMitra === '' || $password === '') {
                return redirect()->back()
                    ->with('error', 'ID Mitra dan password wajib diisi untuk login.');
            }

            $user = $mitraModel
                ->where('id_mitra', $idMitra)
                ->first();

            if (!$user || !password_verify($password, $user['password'])) {
                return redirect()->back()
                    ->with('error', 'ID Mitra atau password salah.');
            }

            session()->regenerate();

            session()->set([
                'auth_role' => 'mitra',
                'user_data' => [
                     'id' => $user['id'],
                    'nama' => $user['nama'],
                    'email' => $user['email'] ?? '',
                    'foto_profil' => $user['foto_profil'] ?? null,
                    'id_mitra' => $user['id_mitra'],
                    'pic' => $user['pic'],
                    'peran' => 'Mitra Kampus',
                    'plat' => $user['plat'],
                    'tipe' => $user['tipe'],
                    'berlaku' => $user['berlaku'],
                ],
            ]);

            return redirect()->to('/mitra/dashboard')
                ->with('sukses', 'Berhasil login ke Akun Member Mitra UP.');
        }
    }

    return view('auth/login_mitra');
    }

}
