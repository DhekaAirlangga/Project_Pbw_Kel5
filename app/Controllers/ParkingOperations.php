<?php

namespace App\Controllers;

use App\Services\ParkingService;
use App\Services\RoleContextService;

class ParkingOperations extends BaseController
{
    public function operate()
    {
        if (! $this->request->is('post')) {
            return $this->response->setStatusCode(403)->setBody('Akses operasi parkir ditolak.');
        }

        /** @var RoleContextService $contexts */
        $contexts = service('roleContext');
        $contexts->activate('faculty_admin');
        if ($contexts->activeRole() !== 'faculty_admin') {
            return $this->response->setStatusCode(403)->setBody('Akses operasi parkir ditolak.');
        }
        $session = service('session');
        $user = $contexts->currentUser();
        $parking = new ParkingService();
        $admin = $parking->authenticatedAdmin((int) ($user['id'] ?? 0));
        if (! $admin || $admin['role'] !== 'faculty_admin' || $admin['location_id'] === null) {
            return $this->response->setStatusCode(403)->setBody('Akun petugas tidak aktif atau tidak memiliki lokasi tugas.');
        }

        $token = $this->request->getPost('csrf_token');
        $expected = $session->get('parking_csrf');
        // CI4 CSRF is always enforced by the global filter. Preserve validation
        // of the legacy parking_csrf value when an old-style form supplies it.
        if ($token !== null && (! is_string($token) || ! is_string($expected) || ! hash_equals($expected, $token))) {
            $session->setFlashdata('error', [
                'Sesi formulir kedaluwarsa. Muat ulang dashboard lalu coba lagi.',
            ]);

            return redirect()->to('/dashboard/faculty-admin');
        }
        $reservationId = filter_var($this->request->getPost('reservation_id'), FILTER_VALIDATE_INT);
        $operation = $this->request->getPost('operation');
        if ($reservationId === false || $reservationId === null
            || ! is_string($operation) || ! in_array($operation, ['start', 'finish'], true)) {
            $session->setFlashdata('error', ['Permintaan operasi parkir tidak valid.']);

            return redirect()->to('/dashboard/faculty-admin#reservations');
        }

        $result = $parking->startOrFinish($admin, (int) $reservationId, $operation, $this->request->getPost());
        if (isset($result['success'])) {
            $session->setFlashdata('sukses', $result['success']);
        } else {
            $session->setFlashdata('error', [$result['error'] ?? 'Operasi parkir tidak dapat diproses.']);
        }

        return redirect()->to('/dashboard/faculty-admin#reservations');
    }
}
