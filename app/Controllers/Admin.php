<?php

namespace App\Controllers;

use App\Models\ParkirLogModel;
use App\Models\PengajuanKendaraanModel;
use App\Models\KendaraanCivitasModel;
use App\Models\UserAdminModel;

class Admin extends BaseController
{
    public function dashboard()
    {
        if (session()->get('auth_role') !== 'admin') {
            return redirect()->to('/login/admin')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $parkirModel = new ParkirLogModel();

        // Ambil daftar pengajuan kendaraan Civitas
        $db = \Config\Database::connect();

        $pengajuan = $db->table('pengajuan_kendaraan p')
            ->select('p.*, c.nama AS civitas_nama, c.npm AS civitas_npm')
            ->join('users_civitas c', 'c.id = p.civitas_id')
            ->orderBy('p.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $kendaraan = $parkirModel
            ->orderBy('id', 'DESC')
            ->findAll();

        $total = count($kendaraan);
        $sedangParkir = 0;
        $sudahKeluar = 0;
        $pendapatan = 0;
        $terpakaiMobil = 0;
        $terpakaiMotor = 0;

        $waktuSekarang = time();

        foreach ($kendaraan as &$item) {
            $durasi = 0;

            if ($item['status'] === 'Parkir') {
                $masuk = strtotime($item['waktu_masuk']);
                $durasi = max(
                    1,
                    (int) ceil(($waktuSekarang - $masuk) / 3600)
                );

                $sedangParkir++;

                if ($item['tipe'] === 'Mobil') {
                    $terpakaiMobil++;
                } elseif ($item['tipe'] === 'Motor') {
                    $terpakaiMotor++;
                }

                $tarif = $item['tipe'] === 'Mobil' ? 5000 : 2000;
                $subtotal = $tarif * $durasi;
                $diskon = $durasi >= 10 ? $subtotal * 0.10 : 0;

                $item['biaya_tampil'] = (int) round($subtotal - $diskon);
            } else {
                $sudahKeluar++;
                $durasi = (int) ($item['durasi_jam'] ?? 0);
                $pendapatan += (int) $item['biaya'];
                $item['biaya_tampil'] = (int) $item['biaya'];
            }

            $item['durasi_tampil'] = $durasi;
        }
        unset($item);

        $data = [
            'user' => session()->get('user_data'),
            'pengajuan' => $pengajuan,
            'kendaraan' => $kendaraan,
            'statistik' => [
                'total' => $total,
                'sedangParkir' => $sedangParkir,
                'keluar' => $sudahKeluar,
                'pendapatan' => $pendapatan,
            ],
            'kapasitas' => [
                'Mobil' => [
                    'kapasitas' => 75,
                    'terpakai' => $terpakaiMobil,
                    'tersedia' => max(0, 75 - $terpakaiMobil),
                ],
                'Motor' => [
                    'kapasitas' => 150,
                    'terpakai' => $terpakaiMotor,
                    'tersedia' => max(0, 150 - $terpakaiMotor),
                ],
            ],
        ];

        return view('admin/dashboard', $data);
    }


public function updateProfile()
{
    if (session()->get('auth_role') !== 'admin') {
        return redirect()->to('/login/admin');
    }

    $userData = session()->get('user_data') ?? [];
    $id = (int) ($userData['id'] ?? 0);

    if ($id <= 0) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Sesi Admin tidak valid. Silakan login kembali.');
    }

    $nama = trim($this->request->getPost('nama') ?? '');
    $username = trim($this->request->getPost('username') ?? '');

    if ($nama === '' || $username === '') {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Nama dan username wajib diisi.');
    }

    if (strlen($nama) > 100 || strlen($username) > 50) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Nama maksimal 100 karakter dan username maksimal 50 karakter.');
    }

    $adminModel = new UserAdminModel();

    $usernameDipakai = $adminModel
        ->where('username', $username)
        ->where('id !=', $id)
        ->first();

    if ($usernameDipakai) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Username sudah digunakan akun Admin lain.');
    }

    $berhasil = $adminModel->update($id, [
        'nama' => $nama,
        'username' => $username,
    ]);

    if (!$berhasil) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Profil Admin gagal diperbarui.');
    }

    $userData['nama'] = $nama;
    $userData['username'] = $username;
    session()->set('user_data', $userData);

    return redirect()->to('/admin/dashboard')
        ->with('sukses', 'Profil Admin berhasil diperbarui.');
}

public function kendaraanMasuk()
{
    if (session()->get('auth_role') !== 'admin') {
        return redirect()->to('/login/admin');
    }

    $plat = strtoupper(trim($this->request->getPost('plat') ?? ''));
    $plat = preg_replace('/[^A-Z0-9]/', '', $plat);

    // Normalisasi plat sesuai aturan source asli
    if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{1,3})$/', $plat, $m)) {
        $plat = $m[1] . ' ' . $m[2] . ' ' . $m[3];
    }

    $tipe = trim($this->request->getPost('tipe') ?? '');
    $peran = trim($this->request->getPost('peran') ?? '');

    // Validasi nomor polisi
    if (!preg_match('/^[A-Z]{1,2} \d{1,4} [A-Z]{1,3}$/', $plat)) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Format plat tidak valid. Contoh: B 1234 ABC.');
    }

    // Validasi tipe kendaraan
    if (!in_array($tipe, ['Mobil', 'Motor'], true)) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Tipe kendaraan harus Motor atau Mobil.');
    }

    // Validasi kategori pengendara sesuai source
    if (!in_array($peran, ['Dosen/Staf/Mahasiswa', 'Mitra'], true)) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Kategori pengendara tidak valid.');
    }

    $parkirModel = new ParkirLogModel();
    $dataParkir = $parkirModel->findAll();

    // Cek kendaraan dengan plat sama yang masih parkir
    foreach ($dataParkir as $item) {
        if ($item['plat'] === $plat && $item['status'] === 'Parkir') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kendaraan ' . $plat . ' masih berstatus Parkir.');
        }
    }

    // Cek kapasitas berdasarkan kendaraan yang masih parkir
    $terpakai = 0;

    foreach ($dataParkir as $item) {
        if ($item['status'] === 'Parkir' && $item['tipe'] === $tipe) {
            $terpakai++;
        }
    }

    $kapasitas = $tipe === 'Mobil' ? 75 : 150;

    if ($terpakai >= $kapasitas) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Kapasitas parkir ' . strtolower($tipe) . ' sudah penuh.');
    }

   // Simpan kendaraan masuk
$berhasil = $parkirModel->insert([
    'plat' => $plat,
    'tipe' => $tipe,
    'peran' => $peran,
    'waktu_masuk' => date('Y-m-d H:i:s'),
    'waktu_keluar' => null,
    'durasi_jam' => null,
    'biaya' => 0,
    'status' => 'Parkir',
]);

if ($berhasil === false) {
    return redirect()->back()
        ->withInput()
        ->with('error', 'Data kendaraan gagal disimpan. Silakan coba kembali.');
}

return redirect()->to('/admin/dashboard')
    ->with('sukses', 'Kendaraan ' . $plat . ' berhasil dicatat.');
}

public function kendaraanKeluar()
{
    if (session()->get('auth_role') !== 'admin') {
        return redirect()->to('/login/admin');
    }

    $id = (int) $this->request->getPost('id');

    if ($id <= 0) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'ID kendaraan tidak valid.');
    }

    $parkirModel = new ParkirLogModel();
    $kendaraan = $parkirModel->find($id);

    if (!$kendaraan || $kendaraan['status'] !== 'Parkir') {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Kendaraan tidak ditemukan atau sudah keluar.');
    }

    $waktuMasuk = strtotime($kendaraan['waktu_masuk']);
    $waktuKeluar = time();

    $durasi = max(
        1,
        (int) ceil(($waktuKeluar - $waktuMasuk) / 3600)
    );

    $tarif = $kendaraan['tipe'] === 'Mobil' ? 5000 : 2000;
    $subtotal = $tarif * $durasi;
    $diskon = $durasi >= 10 ? $subtotal * 0.10 : 0;
    $biaya = (int) round($subtotal - $diskon);

    $berhasil = $parkirModel->update($id, [
    'waktu_keluar' => date('Y-m-d H:i:s', $waktuKeluar),
    'durasi_jam' => $durasi,
    'biaya' => $biaya,
    'status' => 'Keluar',
]);

if ($berhasil === false) {
    return redirect()->to('/admin/dashboard')
        ->with('error', 'Data kendaraan gagal diperbarui. Silakan coba kembali.');
}

    return redirect()->to('/admin/dashboard')
        ->with('sukses', 'Kendaraan ' . $kendaraan['plat'] . ' berhasil dicatat keluar. Total biaya: Rp ' . number_format($biaya, 0, ',', '.'));
}
public function laporan()
{
    if (session()->get('auth_role') !== 'admin') {
        return redirect()->to('/login/admin');
    }

    $parkirModel = new ParkirLogModel();

    $filter = $this->request->getGet('status') ?? 'Semua';

    if (!in_array($filter, ['Semua', 'Parkir', 'Keluar'], true)) {
        $filter = 'Semua';
    }

    $builder = $parkirModel->orderBy('id', 'DESC');

    if ($filter !== 'Semua') {
        $builder->where('status', $filter);
    }

    $kendaraan = $builder->findAll();

    $totalKendaraan = count($kendaraan);
    $totalParkir = 0;
    $totalKeluar = 0;
    $totalPendapatan = 0;

    foreach ($kendaraan as $item) {
        if ($item['status'] === 'Parkir') {
            $totalParkir++;
        } else {
            $totalKeluar++;
            $totalPendapatan += (int) $item['biaya'];
        }
    }

    return view('admin/laporan', [
        'user' => session()->get('user_data'),
        'kendaraan' => $kendaraan,
        'filter' => $filter,
        'statistik' => [
            'total' => $totalKendaraan,
            'parkir' => $totalParkir,
            'keluar' => $totalKeluar,
            'pendapatan' => $totalPendapatan,
        ],
    ]);
    }

public function prosesPengajuan()
{
    if (session()->get('auth_role') !== 'admin') {
        return redirect()->to('/login/admin');
    }

    $id = (int) $this->request->getPost('id');
    $aksi = $this->request->getPost('aksi');
    $catatan = trim($this->request->getPost('catatan_admin') ?? '');

    if ($id <= 0 || !in_array($aksi, ['setujui', 'tolak'], true)) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Data pengajuan tidak valid.');
    }

    $pengajuanModel = new PengajuanKendaraanModel();
    $kendaraanModel = new KendaraanCivitasModel();

    $pengajuan = $pengajuanModel->find($id);

    if (!$pengajuan || $pengajuan['status'] !== 'Menunggu') {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Pengajuan tidak ditemukan atau sudah diproses.');
    }

    // Proses persetujuan
    if ($aksi === 'setujui') {
        $db = \Config\Database::connect();

        // Periksa apakah plat sudah menjadi kendaraan utama Civitas
        $platUtama = $db->table('users_civitas')
            ->where('plat', $pengajuan['plat'])
            ->countAllResults();

        // Periksa apakah plat sudah terdaftar sebagai kendaraan tambahan
        $platTambahan = $kendaraanModel
            ->where('plat', $pengajuan['plat'])
            ->countAllResults();

        if ($platUtama > 0 || $platTambahan > 0) {
            return redirect()->to('/admin/dashboard')
                ->with('error', 'Nomor polisi sudah terdaftar pada akun Civitas lain.');
        }

        $db->transBegin();

        $kendaraanModel->insert([
            'civitas_id' => $pengajuan['civitas_id'],
            'plat'       => $pengajuan['plat'],
            'tipe'       => $pengajuan['tipe'],
            'status'     => 'Aktif',
        ]);

        $pengajuanModel->update($id, [
            'status' => 'Disetujui',
            'catatan_admin' => $catatan ?: null,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to('/admin/dashboard')
                ->with('error', 'Pengajuan gagal disetujui.');
        }

        $db->transCommit();

        return redirect()->to('/admin/dashboard')
            ->with('sukses', 'Pengajuan kendaraan berhasil disetujui.');
    }

    // Proses penolakan
$berhasil = $pengajuanModel->update($id, [
    'status' => 'Ditolak',
    'catatan_admin' => $catatan ?: 'Pengajuan ditolak oleh Admin.',
]);

if ($berhasil === false) {
    return redirect()->to('/admin/dashboard')
        ->with('error', 'Pengajuan gagal ditolak. Silakan coba kembali.');
}

return redirect()->to('/admin/dashboard')
    ->with('sukses', 'Pengajuan kendaraan berhasil ditolak.');
}


public function deletePengajuan()
{
    // Pastikan hanya Admin yang dapat menghapus pengajuan
    if (session()->get('auth_role') !== 'admin') {
        return redirect()->to('/login/admin');
    }

    $id = (int) $this->request->getPost('id');

    if ($id <= 0) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'ID pengajuan tidak valid.');
    }

    $pengajuanModel = new PengajuanKendaraanModel();

    // Cari data pengajuan
    $pengajuan = $pengajuanModel->find($id);

    if (!$pengajuan) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Data pengajuan tidak ditemukan.');
    }

    // Pengajuan yang sudah disetujui tidak boleh dihapus
    if ($pengajuan['status'] === 'Disetujui') {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Pengajuan yang sudah disetujui tidak boleh dihapus.');
    }

    // Hanya status Menunggu dan Ditolak yang boleh dihapus
    if (!in_array($pengajuan['status'], ['Menunggu', 'Ditolak'], true)) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Status pengajuan tidak valid.');
    }

    // Hapus data pengajuan
    $berhasil = $pengajuanModel->delete($id);

    if (!$berhasil) {
        return redirect()->to('/admin/dashboard')
            ->with('error', 'Pengajuan gagal dihapus.');
    }

    return redirect()->to('/admin/dashboard')
        ->with('sukses', 'Data pengajuan berhasil dihapus.');
}

public function logout()
{
    session()->destroy();

    return redirect()->to('/login/admin');
    }

}

