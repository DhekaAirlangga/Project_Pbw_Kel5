<?php

namespace App\Controllers;

use App\Services\ManagerService;
use App\Services\ParkingService;
use App\Services\RoleContextService;

class Manager extends BaseController
{
    public function index()
    {
        /** @var RoleContextService $contexts */
        $contexts = service('roleContext');
        $contexts->activate('manager');
        $user = $contexts->currentUser();
        $admin = (new ParkingService())->authenticatedAdmin((int) ($user['id'] ?? 0));
        if ($admin && $admin['role'] === 'faculty_admin') {
            return redirect()->to('/dashboard/faculty-admin');
        }
        if (! $admin || $admin['role'] !== 'manager') {
            service('session')->setFlashdata('error', [
                'Silakan login menggunakan akun Manager Parkir.',
            ]);

            return redirect()->to('/auth/admin');
        }

        $session = service('session');
        if ($this->request->is('post')) {
            $token = $this->request->getPost('csrf_token');
            $expected = $session->get('manager_csrf');
            // CI4's global CSRF filter is authoritative for the migrated
            // forms. If a legacy manager_csrf field is supplied, continue to
            // validate it as well.
            if ($token !== null && (! is_string($token) || ! is_string($expected) || ! hash_equals($expected, $token))) {
                $result = ['errors' => ['Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.']];
            } else {
                $result = (new ManagerService())->handle($this->request->getPost());
            }
            if (isset($result['success'])) {
                $session->setFlashdata('sukses', $result['success']);
            }
            if (isset($result['errors'])) {
                $session->setFlashdata('error', $result['errors']);
            }

            return redirect()->to('/dashboard/manager');
        }

        $data = (new ManagerService())->managerDashboard();
        $success = $session->getFlashdata('sukses') ?? '';
        $errors = $session->getFlashdata('error') ?? [];
        $managerCsrf = $this->token('manager_csrf');

        return view('dashboard/manager', $data + [
            'user' => $admin,
            'admin' => $admin,
            'csrfToken' => csrf_hash(),
            'managerCsrf' => $managerCsrf,
            'success' => $success,
            'errors' => $errors,
            'pesanSukses' => $success,
            'pesanError' => $errors,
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
