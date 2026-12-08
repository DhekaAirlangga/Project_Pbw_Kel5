<?php

namespace App\Controllers;

use App\Models\ParkirLogModel;

class Mitra extends BaseController
{
    public function dashboard()
    {
        if (session()->get('auth_role') !== 'mitra') {
            return redirect()->to('/login/mitra');
        }

        $user = session()->get('user_data');

        $parkirModel = new ParkirLogModel();

        $riwayatParkir = $parkirModel
            ->where('plat', $user['plat'])
            ->orderBy('waktu_masuk', 'DESC')
            ->findAll();

        return view('mitra/dashboard', [
            'user' => $user,
            'riwayatParkir' => $riwayatParkir,
        ]);
    }

    public function logout()
    {
        session()->remove(['auth_role', 'user_data']);
        session()->regenerate(true);

        return redirect()->to('/login/mitra')
            ->with('sukses', 'Anda berhasil logout.');
    }

public function updateProfile()
{
    if (session()->get('auth_role') !== 'mitra') {
        return redirect()->to('/login/mitra');
    }

    $user = session()->get('user_data');
    $model = new \App\Models\UserMitraModel();

    $id = $user['id'] ?? 0;

    if (!$id) {
        return redirect()->to('/mitra/dashboard')
            ->with('error', 'Identitas akun Mitra tidak ditemukan. Silakan login ulang.');
    }

    $nama = trim($this->request->getPost('nama') ?? '');
    $pic = trim($this->request->getPost('pic') ?? '');
    $email = trim($this->request->getPost('email') ?? '');

    if (
        $nama === '' ||
        $pic === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        return redirect()->to('/mitra/dashboard')
            ->with('error', 'Nama, PIC, dan email harus diisi dengan benar.');
    }

    $emailAda = $model
        ->where('email', $email)
        ->where('id !=', $id)
        ->first();

    if ($emailAda) {
        return redirect()->to('/mitra/dashboard')
            ->with('error', 'Email sudah digunakan akun Mitra lain.');
    }

    $berhasil = $model->update($id, [
    'nama' => $nama,
    'pic' => $pic,
    'email' => $email,
    ]);

    if ($berhasil === false) {
        return redirect()->to('/mitra/dashboard')
            ->with('error', 'Profil Mitra gagal diperbarui. Silakan coba kembali.');
    }

    // Perbarui session
    $user['nama'] = $nama;
    $user['pic'] = $pic;
    $user['email'] = $email;

    session()->set('user_data', $user);

    return redirect()->to('/mitra/dashboard')
        ->with('sukses', 'Profil Mitra berhasil diperbarui.');
    }

}
