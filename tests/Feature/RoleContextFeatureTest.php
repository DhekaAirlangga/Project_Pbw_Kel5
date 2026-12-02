<?php

use App\Services\RoleContextService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class RoleContextFeatureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        service('session')->destroy();
    }

    protected function tearDown(): void
    {
        service('session')->destroy();
        parent::tearDown();
    }

    public function testSeparateRoleContextsSurviveActivationAndRoleOnlyLogout(): void
    {
        $session = service('session');
        $contexts = new RoleContextService($session);

        $contexts->save('civitas', ['npm' => 'T13-CIV', 'nama' => 'Civitas Test']);
        $contexts->save('mitra', ['id_mitra' => 'T13-MITRA', 'nama' => 'Mitra Test']);

        $this->assertTrue($contexts->activate('civitas'));
        $this->assertSame('civitas', $contexts->activeRole());
        $contexts->clear('civitas');
        $this->assertFalse($contexts->activate('civitas'));
        $this->assertTrue($contexts->activate('mitra'));
        $this->assertSame('T13-MITRA', $contexts->currentUser()['id_mitra']);
    }

    public function testUnauthenticatedProtectedRoutesRemainDeniedAcrossRoleAliases(): void
    {
        foreach ([
            '/dashboard/faculty-admin',
            '/dashboard/manager',
            '/reports',
            '/dashboard/dashboard_admin.php',
            '/dashboard/dashboard_manager.php',
            '/dashboard/laporan.php',
        ] as $path) {
            $this->assertContains(
                $this->get($path)->response()->getStatusCode(),
                [302, 403],
                $path,
            );
        }
    }
}
