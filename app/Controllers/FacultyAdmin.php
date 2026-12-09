<?php

namespace App\Controllers;

use App\Services\ManagerService;
use App\Services\ParkingService;
use App\Services\RoleContextService;

class FacultyAdmin extends BaseController
{
    public function index()
    {
        /** @var RoleContextService $contexts */
        $contexts = service('roleContext');
        $contexts->activate('faculty_admin');
        $user = $contexts->currentUser();
        $admin = (new ParkingService())->authenticatedAdmin((int) ($user['id'] ?? 0));
        if ($admin && $admin['role'] === 'manager') {
            return redirect()->to('/dashboard/manager');
        }
        if (! $admin || $admin['role'] !== 'faculty_admin' || $admin['location_id'] === null) {
            service('session')->setFlashdata('error', [
                'Silakan login menggunakan akun Admin Parkir Fakultas.',
            ]);

            return redirect()->to('/auth/admin');
        }

        $locationId = (int) $admin['location_id'];
        $data = (new ManagerService())->facultyDashboard($locationId);
        if ($data === []) {
            return $this->response->setStatusCode(403)->setBody('Lokasi tugas petugas tidak tersedia.');
        }

        $contexts->updateActive('faculty_admin', [
            'role' => 'faculty_admin',
            'location_id' => $locationId,
            'location_name' => $admin['location_name'],
            'nama' => $admin['nama'],
        ]);
        $success = service('session')->getFlashdata('sukses') ?? '';
        $errors = service('session')->getFlashdata('error') ?? [];

        return view('dashboard/faculty_admin', $data + [
            'user' => $admin,
            'admin' => $admin,
            'csrfToken' => csrf_hash(),
            'parkingCsrf' => $this->token('parking_csrf'),
            'success' => $success,
            'errors' => $errors,
            'pesanSukses' => $success,
            'pesanError' => $errors,
            'stat' => $data['stat'] ?? [],
        ]);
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
}
