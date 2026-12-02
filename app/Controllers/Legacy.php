<?php

namespace App\Controllers;

use App\Services\RoleContextService;

class Legacy extends BaseController
{
    public function entry()
    {
        return $this->redirectWithMessage(
            'Kendaraan harus direservasi melalui dashboard pengguna, lalu divalidasi Admin Parkir Fakultas.'
        );
    }

    public function exit()
    {
        return $this->redirectWithMessage(
            'Kendaraan keluar harus dikonfirmasi oleh Admin Parkir Fakultas melalui daftar reservasi aktif.'
        );
    }

    public function resetSession()
    {
        service('session')->remove(['kendaraan', 'error', 'sukses']);

        return redirect()->to('/?beranda=1');
    }

    public function functionDemo()
    {
        return view('tools/function_demo');
    }

    private function redirectWithMessage(string $message)
    {
        $session = service('session');
        $session->setFlashdata('error', [$message]);
        /** @var RoleContextService $contexts */
        $contexts = service('roleContext');
        $role = $contexts->activeRole();
        $routes = [
            'manager' => '/dashboard/manager',
            'faculty_admin' => '/dashboard/faculty-admin',
        ];

        return redirect()->to($role !== null && isset($routes[$role]) ? $routes[$role] : '/?beranda=1');
    }
}
