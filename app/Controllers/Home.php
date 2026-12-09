<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        $contexts = service('roleContext');
        $role = $contexts->activeRole();
        $beranda = $this->request->getGet('beranda') === '1';
        $destinations = [
            'manager' => '/dashboard/manager',
            'faculty_admin' => '/dashboard/faculty-admin',
            'civitas' => '/dashboard/civitas',
            'mitra' => '/dashboard/mitra',
        ];
        if (! $beranda && $role !== null && isset($destinations[$role]) && $contexts->activate($role)) {
            return redirect()->to($destinations[$role]);
        }

        $session = service('session');

        return view('home/index', [
            'role' => $role,
            'authRole' => $role,
            'user' => $contexts->currentUser(),
            'userData' => $contexts->currentUser(),
            'success' => $session->getFlashdata('sukses') ?? '',
            'errors' => $session->getFlashdata('error') ?? [],
            'pesanSukses' => $session->getFlashdata('sukses') ?? '',
            'pesanError' => $session->getFlashdata('error') ?? [],
        ]);
    }
}
