<?php

namespace App\Controllers;

use App\Services\ParkingService;
use App\Services\RoleContextService;

class Reports extends BaseController
{
    public function index()
    {
        /** @var RoleContextService $contexts */
        $contexts = service('roleContext');
        $requestedRole = $this->request->getGet('role');
        if ($requestedRole === null || $requestedRole === '') {
            $role = $contexts->activeRole();
        } else {
            $role = is_string($requestedRole)
                && in_array($requestedRole, ['manager', 'faculty_admin'], true)
                    ? $requestedRole
                    : null;
        }
        if (! in_array($role, ['manager', 'faculty_admin'], true) || ! $contexts->activate($role)) {
            service('session')->setFlashdata('error', ['Silakan login untuk mengakses laporan parkir.']);

            return redirect()->to('/auth/admin');
        }

        $user = $contexts->currentUser();
        $parking = new ParkingService();
        $admin = $parking->authenticatedAdmin((int) ($user['id'] ?? 0));
        if (! $admin || $admin['role'] !== $role) {
            service('session')->setFlashdata('error', [
                'Akun pengelola tidak aktif atau sesi sudah tidak berlaku.',
            ]);

            return redirect()->to('/auth/admin');
        }
        $parking->expireReservations();
        $locations = $parking->locations(false);
        $locationId = null;
        if ($role === 'faculty_admin') {
            $locationId = (int) ($admin['location_id'] ?? 0);
        } else {
            $requestedLocation = filter_var($this->request->getGet('location_id'), FILTER_VALIDATE_INT);
            if ($requestedLocation !== false && $requestedLocation !== null) {
                $locationId = (int) $requestedLocation;
            }
        }
        $status = $this->request->getGet('status') ?? 'Semua';
        $allowedStatuses = ['Semua', 'reserved', 'parking', 'completed', 'expired', 'cancelled'];
        if (! is_string($status) || ! in_array($status, $allowedStatuses, true)) {
            $status = 'Semua';
        }
        $report = $parking->reportData($locationId, $status);
        $success = service('session')->getFlashdata('sukses') ?? '';
        $errors = service('session')->getFlashdata('error') ?? [];

        return view('reports/index', [
            'role' => $role,
            'user' => $admin,
            'locations' => $locations,
            'locationId' => $locationId,
            'filter' => $status,
            'status' => $status,
            'dataLaporan' => $report['rows'],
            'rows' => $report['rows'],
            'stat' => $report['summary'],
            'summary' => $report['summary'],
            'success' => $success,
            'errors' => $errors,
        ]);
    }
}
