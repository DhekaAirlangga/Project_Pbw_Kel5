<?php

use App\Services\AuthService;
use App\Services\ManagerService;
use App\Services\ParkingService;
use Tests\Support\FixtureJourneyTestCase;

/**
 * @internal
 */
final class AuthenticatedFacultyOperationsFeatureTest extends FixtureJourneyTestCase
{
    public function testFacultyAdminOperationsAndReportStayWithinAssignedLocation(): void
    {
        $adminUsername = $this->fixtureValue('PARKIRKU_FIXTURE_FACULTY_A_USERNAME');
        $adminPassword = $this->fixtureValue('PARKIRKU_FIXTURE_ADMIN_PASSWORD');
        $memberId = $this->fixtureValue('PARKIRKU_FIXTURE_CIVITAS_ID');
        $auth = new AuthService();

        $this->assertArrayHasKey('errors', $auth->loginAdmin([
            'admin_username' => $adminUsername,
            'admin_password' => 'intentionally-wrong',
        ]));
        $login = $auth->loginAdmin([
            'admin_username' => $adminUsername,
            'admin_password' => $adminPassword,
        ]);
        $this->assertSame('faculty_admin', $login['role'] ?? null);

        $admin = (new ParkingService($this->fixtureDb))->authenticatedAdmin((int) $login['user']['id']);
        $this->assertNotNull($admin);
        $otherAdmin = $this->fixtureDb->table('users_admin')
            ->where('username', $this->fixtureValue('PARKIRKU_FIXTURE_FACULTY_B_USERNAME'))
            ->where('role', 'faculty_admin')
            ->where('active', 1)
            ->get()
            ->getRowArray();
        $member = $this->fixtureDb->table('users_civitas')->where('npm', $memberId)->get()->getRowArray();
        $this->assertNotNull($otherAdmin);
        $this->assertNotNull($member);
        $this->assertNotSame((int) $admin['location_id'], (int) $otherAdmin['location_id']);

        $ownedId = $this->insertReservation($member, (int) $admin['location_id'], 'T 7111 UP', 'reserved');
        $otherId = $this->insertReservation($member, (int) $otherAdmin['location_id'], 'T 7222 UP', 'reserved');
        $this->insertReservation($member, (int) $otherAdmin['location_id'], 'T 7333 UP', 'completed');

        $parking = new ParkingService($this->fixtureDb);
        $ownDashboard = (new ManagerService($this->fixtureDb))->facultyDashboard((int) $admin['location_id']);
        $this->assertNotEmpty($ownDashboard['reservations']);
        $this->assertSame($ownedId, (int) $ownDashboard['reservations'][0]['id']);
        $this->assertSame(
            'reserved',
            $this->reservationStatus($ownedId),
        );

        $started = $parking->startOrFinish($admin, $ownedId, 'start', [
            'plate' => 'T 7111 UP',
            'vehicle_type' => (string) $member['tipe'],
        ]);
        $this->assertArrayHasKey('success', $started);
        $this->assertSame('parking', $this->reservationStatus($ownedId));

        $finished = $parking->startOrFinish($admin, $ownedId, 'finish', []);
        $this->assertArrayHasKey('success', $finished);
        $this->assertSame('completed', $this->reservationStatus($ownedId));
        $completed = $this->fixtureDb->table('parking_reservations')->where('id', $ownedId)->get()->getRowArray();
        $this->assertGreaterThan(0, (int) $completed['duration_hours']);
        $this->assertSame(0, (int) $completed['cost']);

        $mitra = $this->fixtureDb->table('users_mitra')
            ->where('id_mitra', $this->fixtureValue('PARKIRKU_FIXTURE_MITRA_ID'))
            ->get()
            ->getRowArray();
        $this->assertNotNull($mitra);
        $mitraOwnedId = $this->insertMitraReservation($mitra, (int) $admin['location_id'], 'T 7444 UP', 'parking');
        $mitraFinished = $parking->startOrFinish($admin, $mitraOwnedId, 'finish', []);
        $this->assertArrayHasKey('success', $mitraFinished);
        $mitraCompleted = $this->fixtureDb->table('parking_reservations')->where('id', $mitraOwnedId)->get()->getRowArray();
        $this->assertGreaterThan(0, (int) $mitraCompleted['cost']);

        $outOfScope = $parking->startOrFinish($admin, $otherId, 'start', [
            'plate' => 'T 7222 UP',
            'vehicle_type' => (string) $member['tipe'],
        ]);
        $this->assertArrayHasKey('error', $outOfScope);
        $this->assertSame('reserved', $this->reservationStatus($otherId));

        $report = $parking->reportData((int) $admin['location_id'], 'completed');
        $this->assertCount(2, $report['rows']);
        $this->assertSame(['T 7111 UP', 'T 7444 UP'], array_column($report['rows'], 'plat'));
        $this->assertSame(2, (int) $report['summary']['keluar']);
    }

    /**
     * @param array<string, mixed> $mitra
     */
    private function insertMitraReservation(array $mitra, int $locationId, string $plate, string $status): int
    {
        $this->fixtureDb->query(
            'INSERT INTO parking_reservations
                (user_type, user_ref, user_name, plate, vehicle_type, location_id, status, expires_at, started_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW())',
            [
                'mitra',
                (string) $mitra['id_mitra'],
                (string) $mitra['nama'],
                $plate,
                (string) $mitra['tipe'],
                $locationId,
                $status,
            ],
        );

        return (int) $this->fixtureDb->insertID();
    }

    /**
     * @param array<string, mixed> $member
     */
    private function insertReservation(array $member, int $locationId, string $plate, string $status): int
    {
        $this->fixtureDb->query(
            'INSERT INTO parking_reservations
                (user_type, user_ref, user_name, plate, vehicle_type, location_id, status, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))',
            [
                'civitas',
                (string) $member['npm'],
                (string) $member['nama'],
                $plate,
                (string) $member['tipe'],
                $locationId,
                $status,
            ],
        );
        $id = (int) $this->fixtureDb->insertID();
        if ($status === 'completed') {
            $this->fixtureDb->query(
                'UPDATE parking_reservations
                 SET started_at = DATE_SUB(NOW(), INTERVAL 300 SECOND), ended_at = NOW(),
                     duration_hours = 1, cost = 5000
                 WHERE id = ?',
                [$id],
            );
        }

        return $id;
    }

    private function reservationStatus(int $id): string
    {
        return (string) $this->fixtureDb->table('parking_reservations')
            ->select('status')
            ->where('id', $id)
            ->get()
            ->getRow('status');
    }
}
