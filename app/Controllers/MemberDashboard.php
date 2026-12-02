<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Services\ParkingService;
use App\Services\RoleContextService;

class MemberDashboard extends BaseController
{
    public function civitas()
    {
        return $this->show('civitas');
    }

    public function mitra()
    {
        return $this->show('mitra');
    }

    private function show(string $role)
    {
        $session = service('session');
        /** @var RoleContextService $contexts */
        $contexts = service('roleContext');
        $contexts->activate($role);
        if ($contexts->activeRole() !== $role) {
            $session->setFlashdata('error', [$role === 'mitra'
                ? 'Silakan login terlebih dahulu sebagai Mitra Resmi UP.'
                : 'Silakan login terlebih dahulu sebagai Civitas Akademika.']);

            return redirect()->to('/auth/' . $role);
        }

        $user = $contexts->currentUser();
        $reference = $role === 'mitra' ? (string) ($user['id_mitra'] ?? '') : (string) ($user['npm'] ?? '');
        $parking = new ParkingService();
        $member = $parking->memberByRole($role, $reference);
        if (! $member) {
            $contexts->clear($role);
            $session->setFlashdata('error', ['Akun member tidak ditemukan. Silakan login kembali.']);

            return redirect()->to('/auth/' . $role);
        }

        if ($this->request->is('post')) {
            return $this->handlePost($role, $member, $contexts, $parking);
        }

        $user = (new AuthService())->memberContext($role, $member);
        $contexts->save($role, $user);
        $session->set('profile_token', $session->get('profile_token') ?: bin2hex(random_bytes(32)));
        $profileToken = (string) $session->get('profile_token');
        $parking->expireReservations();
        $locations = $parking->locations();
        $available = [];
        foreach ($locations as $location) {
            $available[] = [
                'location' => $location,
                'slots' => $parking->availability((int) $location['id']),
            ];
        }
        $memberRef = $role === 'mitra' ? (string) $member['id_mitra'] : (string) $member['npm'];
        $config = [
            'title' => $role === 'mitra' ? 'Dashboard Mitra' : 'Dashboard Civitas',
            'login' => '/auth/' . $role,
            'identifierLabel' => $role === 'mitra' ? 'ID Mitra' : 'NIM / NIP',
            'identifier' => $memberRef,
        ];
        $errors = $session->getFlashdata('error') ?? [];
        $success = $session->getFlashdata('sukses') ?? '';
        $date = new \DateTimeImmutable('now');
        $weekDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $fullDate = $weekDays[(int) $date->format('N') - 1] . ', ' . $date->format('d') . ' '
            . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
        $name = $user['nama'] ?? ($role === 'mitra' ? 'Mitra Kampus' : 'Member Civitas');
        $barcodeValue = 'UP-PASS-' . strtoupper(substr(
            hash('sha256', $role . ':' . $memberRef . ':' . ($user['plat'] ?? '')),
            0,
            8
        ));

        return view('member/dashboard', [
            'role' => $role,
            'dashboardRole' => $role,
            'user' => $user,
            'config' => $config,
            'dashboardConfig' => [$role => $config],
            'name' => $name,
            'plate' => $user['plat'] ?? '—',
            'vehicleType' => $user['tipe'] ?? '—',
            'memberPeriod' => $user['berlaku'] ?? '—',
            'memberId' => $memberRef,
            'memberRef' => $memberRef,
            'memberType' => $role === 'civitas' ? 'Civitas · ' . ($user['peran'] ?? 'Mahasiswa') : 'Mitra Kampus',
            'profileMeta' => $role === 'civitas' ? ($user['fakultas'] ?? 'Universitas Pancasila') : 'PIC: ' . ($user['pic'] ?? '—'),
            'initials' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?? '', 0, 2)),
            'profilePhoto' => $user['foto_profil'] ?? '',
            'passDetails' => $this->passDetails($role, $user, $memberRef),
            'barcodeValue' => $barcodeValue,
            'tanggalHariIni' => $fullDate,
            'profileToken' => $profileToken,
            'csrfToken' => csrf_hash(),
            'parkingCsrf' => $this->token('parking_csrf'),
            'success' => $success,
            'errors' => $errors,
            'pesanSukses' => $success,
            'pesanError' => $errors,
            'openProfile' => $session->getFlashdata('open_profile') ?? false,
            'locations' => $locations,
            'ketersediaanFakultasMember' => $available,
            'activeReservation' => $parking->activeReservation($role, $memberRef),
            'history' => $parking->memberHistory($role, $memberRef),
        ]);
    }

    private function handlePost(string $role, array $member, RoleContextService $contexts, ParkingService $parking)
    {
        $input = $this->request->getPost();
        $type = is_scalar($input['form_type'] ?? null) ? (string) $input['form_type'] : '';
        $session = service('session');
        $userRef = $role === 'mitra' ? (string) $member['id_mitra'] : (string) $member['npm'];
        $submittedToken = $input['profile_token'] ?? '';
        if (! is_string($submittedToken) || ! hash_equals((string) $session->get('profile_token'), $submittedToken)) {
            return $this->redirectWith($role, ['error' => ['Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.']], '#parking-location');
        }

        if ($type === 'reserve_parking' || $type === 'cancel_reservation') {
            if ($type === 'reserve_parking') {
                $result = $parking->reserve($role, $userRef, (int) ($input['location_id'] ?? 0));
            } else {
                $result = $parking->cancelReservation($role, $userRef, $input['reservation_id'] ?? null);
            }
            return $this->redirectWith($role, $result, '#parking-location');
        }

        if ($type !== 'update_profile') {
            return $this->redirectWith($role, ['error' => ['Jenis permintaan tidak dikenali.']], '#profile');
        }

        $name = $this->postString('profile_name');
        $email = $this->postString('profile_email');
        $pic = $role === 'mitra' ? $this->postString('profile_pic') : '';
        $errors = [];
        if ($name === '' || strlen($name) > 150) {
            $errors[] = 'Nama wajib diisi dan maksimal 150 karakter.';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = 'Alamat email tidak valid.';
        }
        if ($role === 'mitra' && ($pic === '' || strlen($pic) > 150)) {
            $errors[] = 'Nama penanggung jawab wajib diisi dan maksimal 150 karakter.';
        }
        $file = $this->request->getFile('profile_photo');
        $photoPath = $member['foto_profil'] ?? null;
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (! $file->isValid()) {
                $errors[] = 'Foto gagal diunggah. Pilih ulang file foto.';
            } elseif ($file->getSize() > 3 * 1024 * 1024) {
                $errors[] = 'Ukuran foto maksimal 3 MB.';
            } elseif (! isset($mimes[$file->getMimeType()])) {
                $errors[] = 'Format foto harus JPG, PNG, atau WEBP.';
            }
        }
        if (! $errors) {
            $table = $role === 'mitra' ? 'users_mitra' : 'users_civitas';
            $idColumn = $role === 'mitra' ? 'id_mitra' : 'npm';
            $duplicate = db_connect()->table($table)->where('email', $email)
                ->where($idColumn . ' <>', $userRef)->countAllResults();
            if ($duplicate > 0) {
                $errors[] = 'Email tersebut sudah digunakan akun lain.';
            }
        }
        if ($errors) {
            return $this->redirectWith($role, ['error' => $errors, 'open_profile' => true], '#profile');
        }

        if ($file && $file->getError() === UPLOAD_ERR_OK) {
            $directory = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'profiles';
            if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
                return $this->redirectWith($role, [
                    'error' => ['Folder foto profil tidak tersedia atau tidak memiliki izin tulis.'],
                    'open_profile' => true,
                ], '#profile');
            }
            try {
                $fileName = $file->getRandomName();
                $file->move($directory, $fileName);
                $photoPath = 'assets/images/profiles/' . $fileName;
            } catch (\Throwable) {
                return $this->redirectWith($role, [
                    'error' => ['Foto profil tidak dapat disimpan. Silakan coba lagi.'],
                    'open_profile' => true,
                ], '#profile');
            }
        }

        $db = db_connect();
        if ($role === 'mitra') {
            $db->table('users_mitra')->where('id_mitra', $userRef)->update([
                'nama' => $name, 'pic' => $pic, 'email' => $email, 'foto_profil' => $photoPath,
            ]);
        } else {
            $db->table('users_civitas')->where('npm', $userRef)->update([
                'nama' => $name, 'email' => $email, 'foto_profil' => $photoPath,
            ]);
        }
        $contexts->updateActive($role, [
            'nama' => $name, 'email' => $email, 'foto_profil' => $photoPath,
            ...($role === 'mitra' ? ['pic' => $pic] : []),
        ]);

        return $this->redirectWith($role, ['success' => 'Profil berhasil diperbarui.'], '#profile');
    }

    private function passDetails(string $role, array $user, string $reference): array
    {
        if ($role === 'mitra') {
            return [
                ['Nama Badan Usaha:', $user['nama'] ?? '—'],
                ['ID Kemitraan:', $reference],
                ['Penanggung Jawab (PIC):', $user['pic'] ?? '—'],
                ['Paket Langganan:', $user['berlaku'] ?? '—'],
                ['Nomor Polisi (Plat):', $user['plat'] ?? '—'],
                ['Kendaraan Operasional:', $user['tipe'] ?? '—'],
            ];
        }

        return [
            ['Nama Pemilik:', $user['nama'] ?? '—'],
            ['NPM / NIP:', $reference],
            ['Fakultas / Unit:', $user['fakultas'] ?? 'Tidak berlaku'],
            ['Jenjang Pendidikan:', ($user['jenjang'] ?? '') ?: 'Tidak berlaku'],
            ['Program Studi:', ($user['program_studi'] ?? '') ?: 'Tidak berlaku'],
            ['Kategori:', $user['peran'] ?? 'Civitas'],
            ['Nomor Polisi (Plat):', $user['plat'] ?? '—'],
            ['Jenis Kendaraan:', $user['tipe'] ?? '—'],
        ];
    }

    private function token(string $key): string
    {
        $session = service('session');
        $token = $session->get($key);
        if (! is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $session->set($key, $token);
        }

        return $token;
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) ? trim($value) : '';
    }

    private function redirectWith(string $role, array $result, string $fragment)
    {
        $session = service('session');
        if (isset($result['success'])) {
            $session->setFlashdata('sukses', $result['success']);
        }
        if (isset($result['error'])) {
            $session->setFlashdata('error', (array) $result['error']);
        }
        if (! empty($result['open_profile'])) {
            $session->setFlashdata('open_profile', true);
        }

        return redirect()->to('/dashboard/' . $role . $fragment);
    }
}
