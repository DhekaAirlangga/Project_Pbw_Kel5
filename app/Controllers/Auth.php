<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Services\RoleContextService;

class Auth extends BaseController
{
    private AuthService $auth;
    private RoleContextService $contexts;

    protected function initialize(): void
    {
        $this->auth = new AuthService();
        $this->contexts = service('roleContext');
    }

    public function civitas()
    {
        return $this->handleMemberAuth('civitas');
    }

    public function mitra()
    {
        return $this->handleMemberAuth('mitra');
    }

    public function admin()
    {
        $this->initialize();
        $this->contexts->synchronize();
        $errors = [];
        $session = service('session');
        $success = $session->getFlashdata('sukses') ?? '';
        if ($this->request->is('post')) {
            $result = $this->auth->loginAdmin($this->request->getPost());
            $errors = $result['errors'] ?? [];
            if (isset($result['user'], $result['role'])) {
                $this->contexts->save($result['role'], $result['user']);
                $session->setFlashdata('sukses', $result['success']);

                return redirect()->to($result['role'] === 'manager'
                    ? '/dashboard/manager'
                    : '/dashboard/faculty-admin');
            }
        }

        return view('auth/admin', $this->authViewData($errors, $success));
    }

    public function logout()
    {
        $this->initialize();
        $role = $this->request->getPost('role');
        if ($role === null || $role === '') {
            $role = $this->contexts->activeRole();
        } elseif (! $this->contexts->isRole($role)) {
            $role = null;
        }
        if ($role !== null) {
            $this->contexts->clear($role);
        }
        service('session')->setFlashdata('sukses', 'Anda telah berhasil keluar (logout) dari sistem parkir.');

        return redirect()->to('/?beranda=1');
    }

    public function legacyLogout()
    {
        return redirect()->to('/?beranda=1');
    }

    private function handleMemberAuth(string $role)
    {
        $this->initialize();
        $this->contexts->activate($role);
        $errors = [];
        $session = service('session');
        $success = $session->getFlashdata('sukses') ?? '';
        $showRegister = false;

        if ($this->request->is('post')) {
            $input = $this->request->getPost();
            $formType = is_scalar($input['form_type'] ?? null) ? (string) $input['form_type'] : '';
            $showRegister = $formType === 'register_' . $role;
            if ($role === 'civitas' && $formType === 'register_civitas') {
                $result = $this->auth->registerCivitas($input);
            } elseif ($role === 'civitas' && $formType === 'login_civitas') {
                $result = $this->auth->loginCivitas($input);
            } elseif ($role === 'mitra' && $formType === 'register_mitra') {
                $result = $this->auth->registerMitra($input);
            } elseif ($role === 'mitra' && $formType === 'login_mitra') {
                $result = $this->auth->loginMitra($input);
            } else {
                $result = ['errors' => ['Jenis permintaan tidak dikenali.']];
            }

            $errors = $result['errors'] ?? [];
            if (isset($result['user'])) {
                $this->contexts->save($role, $result['user']);
                $session->setFlashdata('sukses', $result['success']);

                return redirect()->to('/dashboard/' . $role);
            }
        } elseif ($this->contexts->activate($role)) {
            return redirect()->to('/dashboard/' . $role);
        }

        return view('auth/' . $role, $this->authViewData($errors, $success) + [
            'showRegister' => $showRegister,
            'show_register' => $showRegister,
        ]);
    }

    private function authViewData(array $errors, string $success): array
    {
        return [
            'errors' => $errors,
            'success' => $success,
            'pesanError' => $errors,
            'pesanSukses' => $success,
        ];
    }
}
