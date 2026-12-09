<?php

use App\Services\AuthService;
use App\Services\ManagerService;
use App\Services\ParkingService;
use Tests\Support\FixtureJourneyTestCase;

/**
 * @internal
 */
final class AuthenticatedManagerJourneysFeatureTest extends FixtureJourneyTestCase
{
    public function testManagerLocationAdminAndReportWorkflowPersistsFixtureOnly(): void
    {
        $username = $this->fixtureValue('PARKIRKU_FIXTURE_MANAGER_USERNAME');
        $password = $this->fixtureValue('PARKIRKU_FIXTURE_ADMIN_PASSWORD');
        $auth = new AuthService();

        $this->assertArrayHasKey('errors', $auth->loginAdmin([
            'admin_username' => $username,
            'admin_password' => 'intentionally-wrong',
        ]));
        $login = $auth->loginAdmin([
            'admin_username' => $username,
            'admin_password' => $password,
        ]);
        $this->assertSame('manager', $login['role'] ?? null);

        $manager = (new ParkingService($this->fixtureDb))->authenticatedAdmin((int) $login['user']['id']);
        $this->assertNotNull($manager);
        $this->assertSame('manager', $manager['role']);

        $locationName = 'T14.2 Validation ' . bin2hex(random_bytes(5));
        $adminUsername = 't142-' . bin2hex(random_bytes(5));
        $adminPassword = 'FixtureAdmin-' . bin2hex(random_bytes(6));
        $managerService = new ManagerService($this->fixtureDb);

        $createdLocation = $managerService->handle([
            'form_type' => 'create_location',
            'name' => $locationName,
            'capacity_car' => '5',
            'capacity_motor' => '10',
        ]);
        $this->assertArrayHasKey('success', $createdLocation);
        $location = $this->fixtureDb->table('parking_locations')
            ->where('name', $locationName)
            ->get()
            ->getRowArray();
        $this->assertNotNull($location);
        $this->assertSame(5, (int) $location['capacity_car']);
        $this->assertSame(10, (int) $location['capacity_motor']);

        $createdAdmin = $managerService->handle([
            'form_type' => 'create_faculty_admin',
            'name' => 'Fixture Admin ' . substr($adminUsername, -5),
            'username' => $adminUsername,
            'password' => $adminPassword,
            'location_id' => (string) $location['id'],
        ]);
        $this->assertArrayHasKey('success', $createdAdmin);
        $newAdmin = $this->fixtureDb->table('users_admin')
            ->where('username', $adminUsername)
            ->where('role', 'faculty_admin')
            ->get()
            ->getRowArray();
        $this->assertNotNull($newAdmin);
        $this->assertSame((int) $location['id'], (int) $newAdmin['location_id']);
        $this->assertSame(1, (int) $newAdmin['active']);
        $this->assertTrue(password_verify($adminPassword, $newAdmin['password']));

        $invalidLocationName = 'T14.2 Invalid ' . bin2hex(random_bytes(4));
        $invalid = $managerService->handle([
            'form_type' => 'create_location',
            'name' => $invalidLocationName,
            'capacity_car' => '5001',
            'capacity_motor' => '1',
        ]);
        $this->assertArrayHasKey('errors', $invalid);

        $report = (new ParkingService($this->fixtureDb))->reportData((int) $location['id'], 'Semua');
        $this->assertSame([], $report['rows']);
        $dashboard = $managerService->managerDashboard();
        $this->assertContains((int) $location['id'], array_map(
            static fn (array $row): int => (int) $row['id'],
            $dashboard['locations'],
        ));
        $this->assertSame(
            0,
            $this->fixtureDb->table('parking_locations')
                ->where('name', $invalidLocationName)
                ->countAllResults(),
        );
    }
}
