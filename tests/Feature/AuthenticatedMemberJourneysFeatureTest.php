<?php

use App\Services\AuthService;
use App\Services\ParkingService;
use Tests\Support\FixtureJourneyTestCase;

/**
 * @internal
 */
final class AuthenticatedMemberJourneysFeatureTest extends FixtureJourneyTestCase
{
    public function testCivitasLoginReservationCancellationAndHistoryRoundTrip(): void
    {
        $this->exerciseMemberJourney('civitas');
    }

    public function testMitraLoginReservationCancellationAndHistoryRoundTrip(): void
    {
        $this->exerciseMemberJourney('mitra');
    }

    private function exerciseMemberJourney(string $role): void
    {
        $id = $this->fixtureValue(
            $role === 'civitas' ? 'PARKIRKU_FIXTURE_CIVITAS_ID' : 'PARKIRKU_FIXTURE_MITRA_ID',
        );
        $password = $this->fixtureValue('PARKIRKU_FIXTURE_MEMBER_PASSWORD');
        $auth = new AuthService();
        $badCredentials = $role === 'civitas'
            ? $auth->loginCivitas(['civitas_login_npm' => $id, 'civitas_login_pass' => 'intentionally-wrong'])
            : $auth->loginMitra(['mitra_login_id' => $id, 'mitra_login_pass' => 'intentionally-wrong']);
        $this->assertArrayHasKey('errors', $badCredentials);

        $login = $role === 'civitas'
            ? $auth->loginCivitas(['civitas_login_npm' => $id, 'civitas_login_pass' => $password])
            : $auth->loginMitra(['mitra_login_id' => $id, 'mitra_login_pass' => $password]);
        $this->assertArrayHasKey('user', $login);
        $this->assertSame(
            $id,
            (string) ($login['user'][$role === 'mitra' ? 'id_mitra' : 'npm'] ?? ''),
        );

        $parking = new ParkingService($this->fixtureDb);
        $member = $parking->memberByRole($role, $id);
        $this->assertNotNull($member);
        $testPlate = 'T ' . random_int(1000, 9999) . ' UP';
        $this->fixtureDb->table($role === 'mitra' ? 'users_mitra' : 'users_civitas')
            ->where($role === 'mitra' ? 'id_mitra' : 'npm', $id)
            ->update(['plat' => $testPlate]);
        $member['plat'] = $testPlate;
        $vehicleType = (string) $member['tipe'];
        $capacityColumn = $vehicleType === 'Mobil' ? 'capacity_car' : 'capacity_motor';
        $location = $this->fixtureDb->table('parking_locations')
            ->where('active', 1)
            ->where($capacityColumn . ' >', 0)
            ->orderBy('id')
            ->get()
            ->getRowArray();
        $this->assertNotNull($location);

        $availableBefore = $parking->availability((int) $location['id'])[$vehicleType]['tersedia'];
        $reserved = $parking->reserve($role, $id, (int) $location['id']);
        $this->assertArrayHasKey('success', $reserved);
        $this->assertSame($availableBefore - 1, $parking->availability((int) $location['id'])[$vehicleType]['tersedia']);

        $active = $parking->activeReservation($role, $id);
        $this->assertNotNull($active, 'Successful reservation must be visible to its authenticated owner.');
        $this->assertSame((int) $location['id'], (int) $active['location_id']);
        $this->assertSame((string) $member['plat'], (string) $active['plate']);
        $this->assertNotEmpty($active['expires_at']);

        $cancelled = $parking->cancelReservation($role, $id, $active['id']);
        $this->assertArrayHasKey('success', $cancelled);
        $status = $this->fixtureDb->table('parking_reservations')
            ->select('status')
            ->where('id', (int) $active['id'])
            ->get()
            ->getRow('status');
        $this->assertSame('cancelled', $status);
        $this->assertNull($parking->activeReservation($role, $id));
        $this->assertSame(
            $availableBefore,
            $parking->availability((int) $location['id'])[$vehicleType]['tersedia'],
            'Cancellation must release the reserved vehicle-type slot.',
        );

        $history = $parking->memberHistory($role, $id);
        $this->assertNotEmpty($history);
        $this->assertSame((string) $member['plat'], (string) $history[0]['plat']);
    }
}
