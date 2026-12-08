<?php

namespace App\Controllers;

class Civitas extends BaseController
{
   

public function dashboard()
{
    if (session()->get('auth_role') !== 'civitas') {
        return redirect()->to('/login/civitas');
    }

    $user = session()->get('user_data');

    $db = \Config\Database::connect();

    // Ambil ID Civitas berdasarkan NPM
    $civitas = $db->table('users_civitas')
        ->select('id')
        ->where('npm', $user['npm'])
        ->get()
        ->getRowArray();

    if (!$civitas) {
        return redirect()->to('/login/civitas')
            ->with('error', 'Data Civitas tidak ditemukan.');
    }

    $civitasId = $civitas['id'];

    // Ambil kendaraan tambahan yang sudah disetujui
    $kendaraanTambahan = $db->table('kendaraan_civitas')
        ->where('civitas_id', $civitasId)
        ->where('status', 'Aktif')
        ->orderBy('id', 'DESC')
        ->get()
        ->getResultArray();

    // Ambil seluruh riwayat pengajuan kendaraan
    $pengajuanSaya = $db->table('pengajuan_kendaraan')
        ->where('civitas_id', $civitasId)
        ->orderBy('created_at', 'DESC')
        ->get()
        ->getResultArray();

    // Gabungkan plat utama dan kendaraan tambahan
    $daftarPlat = [];

    if (!empty($user['plat'])) {
        $daftarPlat[] = $user['plat'];
    }

    foreach ($kendaraanTambahan as $kendaraan) {
        $daftarPlat[] = $kendaraan['plat'];
    }

    $daftarPlat = array_unique($daftarPlat);

    // Ambil riwayat parkir seluruh kendaraan Civitas
    $riwayatParkir = [];

    if (!empty($daftarPlat)) {
        $riwayatParkir = $db->table('parkir_log')
            ->whereIn('plat', $daftarPlat)
            ->orderBy('waktu_masuk', 'DESC')
            ->get()
            ->getResultArray();
    }

    return view('civitas/dashboard', [
        'riwayatParkir' => $riwayatParkir,
        'kendaraanTambahan' => $kendaraanTambahan,
        'pengajuanSaya' => $pengajuanSaya,
    ]);
}


public function updateProfile()
{
    if (session()->get('auth_role') !== 'civitas') {
        return redirect()->to('/login/civitas');
    }

    $userData = session()->get('user_data');
    $npm = $userData['npm'];

    $nama = trim($this->request->getPost('profile_name') ?? '');
    $email = trim($this->request->getPost('profile_email') ?? '');

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return redirect()->to('/civitas/dashboard')
            ->with('error', 'Nama dan email harus diisi dengan benar.');
    }

    $model = new \App\Models\UserCivitasModel();

    // Pastikan email tidak digunakan akun Civitas lain
    $emailAda = $model
        ->where('email', $email)
        ->where('npm !=', $npm)
        ->first();

    if ($emailAda) {
        return redirect()->to('/civitas/dashboard')
            ->with('error', 'Email sudah digunakan akun lain.');
    }

    $dataUpdate = [
        'nama' => $nama,
        'email' => $email,
    ];

    // Upload foto profil jika pengguna memilih foto baru
    $foto = $this->request->getFile('profile_photo');

    if ($foto && $foto->isValid() && !$foto->hasMoved()) {

        $aturanFoto = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];

        $ekstensi = strtolower($foto->getExtension());

        if (
            !isset($aturanFoto[$ekstensi]) ||
            $foto->getSizeByUnit('mb') > 2
        ) {
            return redirect()->to('/civitas/dashboard')
                ->with('error', 'Foto harus JPG, JPEG, PNG, atau WEBP maksimal 2 MB.');
        }

        $folder = FCPATH . 'assets/images/profiles/';

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $namaFoto = $foto->getRandomName();
        $foto->move($folder, $namaFoto);

        $dataUpdate['foto_profil'] = 'assets/images/profiles/' . $namaFoto;
    }

    // Update data profil
$berhasil = $model->where('npm', $npm)
    ->set($dataUpdate)
    ->update();

if ($berhasil === false) {
    return redirect()->to('/civitas/dashboard')
        ->with('error', 'Profil gagal diperbarui. Silakan coba kembali.');
}

    // Perbarui data session
    $userData['nama'] = $nama;
    $userData['email'] = $email;

    if (isset($dataUpdate['foto_profil'])) {
        $userData['foto_profil'] = $dataUpdate['foto_profil'];
    }

    session()->set('user_data', $userData);

    return redirect()->to('/civitas/dashboard')
        ->with('sukses', 'Profil berhasil diperbarui.');
    }

public function logout()
{
    session()->remove(['auth_role', 'user_data']);
    session()->regenerate(true);

    return redirect()->to('/login/civitas')
        ->with('sukses', 'Anda berhasil logout.');
    }

}
