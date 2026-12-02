<?php

namespace App\Services;

use App\Models\AdminUserModel;
use App\Models\CivitasUserModel;
use App\Models\MitraUserModel;

class AuthService
{
    private CivitasUserModel $civitas;
    private MitraUserModel $mitra;
    private AdminUserModel $admins;

    public function __construct()
    {
        $this->civitas = new CivitasUserModel();
        $this->mitra = new MitraUserModel();
        $this->admins = new AdminUserModel();
    }

    public function registerCivitas(array $input): array
    {
        $name = $this->text($input, 'civitas_nama');
        $email = $this->text($input, 'civitas_email');
        $npm = $this->text($input, 'civitas_npm');
        $password = $this->text($input, 'civitas_password');
        $role = $this->text($input, 'civitas_peran', 'Mahasiswa');
        $faculty = $this->text($input, 'civitas_fakultas', 'Fakultas Teknik');
        $level = $this->text($input, 'civitas_jenjang');
        $program = $this->text($input, 'civitas_program_studi');
        $plate = $this->normalizePlate($this->text($input, 'civitas_plat'));
        $type = $this->text($input, 'civitas_tipe', 'Mobil');

        $errors = [];
        if ($name === '' || $email === '' || $npm === '' || $password === '' || $plate === '') {
            $errors[] = 'Semua kolom bertanda bintang (*) wajib diisi.';
        } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = 'Alamat email tidak valid.';
        } elseif ($role === 'Mahasiswa' && ($program === '' || ! in_array($level, ['S1', 'D3', 'D4'], true))) {
            $errors[] = 'Mahasiswa wajib mengisi program studi dan jenjang pendidikan.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        } elseif (! $this->validPlate($plate)) {
            $errors[] = 'Format plat nomor tidak valid. Contoh: B 1234 UP.';
        } elseif (! in_array($role, ['Mahasiswa', 'Dosen', 'Tenaga Kependidikan'], true)
            || ! in_array($faculty, [
                'Fakultas Teknik', 'Fakultas Farmasi', 'Fakultas Hukum',
                'Fakultas Ekonomi & Bisnis', 'Fakultas Psikologi',
                'Fakultas Ilmu Komunikasi', 'Fakultas Pariwisata', 'Sekolah Pascasarjana',
            ], true)
            || ! in_array($type, ['Mobil', 'Motor'], true)) {
            $errors[] = 'Data peran, fakultas, atau tipe kendaraan tidak valid.';
        }
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $duplicate = $this->civitas->groupStart()
            ->where('npm', $npm)->orWhere('email', $email)->groupEnd()->first();
        if ($duplicate) {
            return ['errors' => ['NPM/NIP atau email sudah terdaftar. Silakan login.']];
        }

        $this->civitas->insert([
            'nama' => $name,
            'email' => $email,
            'npm' => $npm,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'peran' => $role,
            'fakultas' => $faculty,
            'jenjang' => $role === 'Mahasiswa' ? $level : null,
            'program_studi' => $role === 'Mahasiswa' ? $program : null,
            'plat' => $plate,
            'tipe' => $type,
        ]);

        return [
            'user' => [
                'nama' => $name, 'email' => $email, 'foto_profil' => null, 'npm' => $npm,
                'peran' => $role, 'fakultas' => $faculty,
                'jenjang' => $role === 'Mahasiswa' ? $level : '',
                'program_studi' => $role === 'Mahasiswa' ? $program : '',
                'plat' => $plate, 'tipe' => $type, 'berlaku' => '1 Semester (6 Bulan)',
            ],
            'success' => "Pendaftaran member {$name} berhasil! Kartu E-Parking Pass UP Anda telah aktif.",
        ];
    }

    public function loginCivitas(array $input): array
    {
        $npm = $this->text($input, 'civitas_login_npm');
        $password = $this->text($input, 'civitas_login_pass');
        if ($npm === '' || $password === '') {
            return ['errors' => ['NPM/NIP dan password wajib diisi.']];
        }

        $user = $this->civitas->byNpm($npm);
        if (! $user || ! password_verify($password, $user['password'])) {
            return ['errors' => ['NPM/NIP atau password salah.']];
        }

        return [
            'user' => $this->civitasContext($user),
            'success' => 'Berhasil login ke Akun Member Civitas UP.',
        ];
    }

    public function registerMitra(array $input): array
    {
        $name = $this->text($input, 'mitra_nama');
        $pic = $this->text($input, 'mitra_pic');
        $email = $this->text($input, 'mitra_email');
        $plate = $this->normalizePlate($this->text($input, 'mitra_plat'));
        $type = $this->text($input, 'mitra_tipe', 'Mobil');
        $package = $this->text($input, 'mitra_paket', '1 Bulan');
        $password = $this->text($input, 'mitra_password');

        $errors = [];
        if ($name === '' || $pic === '' || $email === '' || $plate === '' || $password === '') {
            $errors[] = 'Semua kolom bertanda bintang (*) wajib diisi.';
        } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = 'Alamat email tidak valid.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        } elseif (! $this->validPlate($plate)) {
            $errors[] = 'Format plat nomor tidak valid. Contoh: B 9012 UP.';
        } elseif (! in_array($type, ['Mobil', 'Motor'], true) || ! in_array($package, ['1 Bulan', '6 Bulan'], true)) {
            $errors[] = 'Pilihan tipe kendaraan atau paket tidak valid.';
        }
        if ($errors !== []) {
            return ['errors' => $errors];
        }

        if ($this->mitra->where('email', $email)->first()) {
            return ['errors' => ['Email tersebut sudah terdaftar. Silakan login atau gunakan email lain.']];
        }

        $id = '';
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $candidate = 'MTR-UP-' . random_int(100000, 999999);
            if (! $this->mitra->where('id_mitra', $candidate)->first()) {
                $id = $candidate;
                break;
            }
        }
        if ($id === '') {
            return ['errors' => ['ID Mitra belum dapat dibuat. Silakan coba kembali.']];
        }

        $membership = $package . ' (Aktif)';
        $this->mitra->insert([
            'id_mitra' => $id,
            'nama' => $name,
            'pic' => $pic,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'plat' => $plate,
            'tipe' => $type,
            'berlaku' => $membership,
        ]);

        return [
            'user' => [
                'nama' => $name, 'email' => $email, 'foto_profil' => null, 'id_mitra' => $id,
                'pic' => $pic, 'peran' => 'Mitra Kampus', 'plat' => $plate,
                'tipe' => $type, 'berlaku' => $membership,
            ],
            'success' => "Pendaftaran mitra {$name} berhasil. ID Mitra Anda: {$id}. Simpan ID dan password untuk login.",
        ];
    }

    public function loginMitra(array $input): array
    {
        $id = $this->text($input, 'mitra_login_id');
        $password = $this->text($input, 'mitra_login_pass');
        if ($id === '' || $password === '') {
            return ['errors' => ['ID Mitra dan password wajib diisi untuk login.']];
        }
        $user = $this->mitra->byMitraId($id);
        if (! $user || ! password_verify($password, $user['password'])) {
            return ['errors' => ['ID Mitra atau password salah.']];
        }

        return [
            'user' => $this->mitraContext($user),
            'success' => 'Berhasil login ke Akun Member Mitra UP.',
        ];
    }

    public function loginAdmin(array $input): array
    {
        $username = $this->text($input, 'admin_username');
        $password = $this->text($input, 'admin_password');
        if ($username === '' || $password === '') {
            return ['errors' => ['Username dan password admin wajib diisi.']];
        }

        $user = $this->admins->select('users_admin.*, parking_locations.name AS location_name')
            ->join('parking_locations', 'parking_locations.id = users_admin.location_id', 'left')
            ->where('users_admin.username', $username)
            ->first();
        if (! $user || ! password_verify($password, $user['password'])) {
            return ['errors' => ['Username atau password salah.']];
        }
        if ((int) $user['active'] !== 1) {
            return ['errors' => ['Akun ini sudah dinonaktifkan. Hubungi Manager Parkir.']];
        }
        if (! in_array($user['role'], ['manager', 'faculty_admin'], true)
            || ($user['role'] === 'faculty_admin' && $user['location_id'] === null)) {
            return ['errors' => ['Akun petugas belum memiliki hak akses atau lokasi fakultas. Hubungi Manager Parkir.']];
        }

        return [
            'role' => $user['role'],
            'user' => [
                'id' => (int) $user['id'],
                'nama' => $user['nama'],
                'role' => $user['role'],
                'location_id' => $user['location_id'] === null ? null : (int) $user['location_id'],
                'location_name' => $user['location_name'],
            ],
            'success' => 'Selamat bertugas! Dashboard Operasional Parkir UP terbuka.',
        ];
    }

    public function memberContext(string $role, array $user): array
    {
        return $role === 'mitra' ? $this->mitraContext($user) : $this->civitasContext($user);
    }

    private function civitasContext(array $user): array
    {
        return [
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
        ];
    }

    private function mitraContext(array $user): array
    {
        return [
            'nama' => $user['nama'],
            'email' => $user['email'] ?? '',
            'foto_profil' => $user['foto_profil'] ?? null,
            'id_mitra' => $user['id_mitra'],
            'pic' => $user['pic'],
            'peran' => 'Mitra Kampus',
            'plat' => $user['plat'],
            'tipe' => $user['tipe'],
            'berlaku' => $user['berlaku'],
        ];
    }

    private function text(array $input, string $key, string $default = ''): string
    {
        $value = $input[$key] ?? $default;

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function normalizePlate(string $plate): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', trim($plate)) ?? '');
        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{1,3})$/', $clean, $matches)) {
            return $matches[1] . ' ' . $matches[2] . ' ' . $matches[3];
        }

        return $clean;
    }

    private function validPlate(string $plate): bool
    {
        return strlen($plate) >= 4
            && strlen($plate) <= 11
            && preg_match('/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/', $plate) === 1;
    }
}
