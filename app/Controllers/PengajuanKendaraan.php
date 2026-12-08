<?php

namespace App\Controllers;

use App\Models\PengajuanKendaraanModel;

class PengajuanKendaraan extends BaseController
{
    public function simpan()
    {
        // Pastikan pengguna sudah login sebagai Civitas
        if (session()->get('auth_role') !== 'civitas') {
            return redirect()->to('/login/civitas');
        }

        // Ambil data Civitas dari session
        $user = session()->get('user_data');

        if (!$user || empty($user['npm'])) {
            return redirect()->to('/login/civitas')
                ->with('error', 'Sesi login tidak valid. Silakan login kembali.');
        }

        // Ambil ID Civitas langsung dari database berdasarkan NPM
        $db = \Config\Database::connect();

        $civitas = $db->table('users_civitas')
            ->select('id')
            ->where('npm', $user['npm'])
            ->get()
            ->getRowArray();

        if (!$civitas) {
            return redirect()->back()
                ->with('error', 'Data akun Civitas tidak ditemukan.');
        }

        $civitasId = $civitas['id'];

        // Validasi nomor polisi
        $platInput = strtoupper(trim($this->request->getPost('plat') ?? ''));
        $platBersih = preg_replace('/[^A-Z0-9]/', '', $platInput);

        if (!preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{1,3})$/', $platBersih, $match)) {
            return redirect()->back()
                ->with('error', 'Format nomor polisi tidak valid.');
        }

        $plat = $match[1] . ' ' . $match[2] . ' ' . $match[3];

        // Validasi jenis kendaraan
        $tipe = $this->request->getPost('tipe');

        if (!in_array($tipe, ['Mobil', 'Motor'], true)) {
            return redirect()->back()
                ->with('error', 'Jenis kendaraan tidak valid.');
        }

        $model = new PengajuanKendaraanModel();

        // Cek apakah masih ada pengajuan yang menunggu
        $masihMenunggu = $model
            ->where('civitas_id', $civitasId)
            ->where('status', 'Menunggu')
            ->first();

        if ($masihMenunggu) {
            return redirect()->back()
                ->with('error', 'Masih ada pengajuan yang menunggu persetujuan Admin.');
        }

        // Simpan pengajuan kendaraan
        $model->insert([
            'civitas_id' => $civitasId,
            'plat'       => $plat,
            'tipe'       => $tipe,
            'status'     => 'Menunggu',
        ]);

        return redirect()->to('/civitas/dashboard')
            ->with('sukses', 'Pengajuan kendaraan berhasil dikirim.');
    }
}
