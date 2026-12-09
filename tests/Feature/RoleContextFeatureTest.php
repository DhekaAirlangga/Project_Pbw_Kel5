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

    public function testGetLogoutAliasesDoNotClearRoleContexts(): void
    {
        $contexts = [
            'civitas' => ['npm' => 'T13-CIV'],
            'manager' => ['id' => 101],
        ];
        $session = [
            'auth_role' => 'civitas',
            'user_data' => $contexts['civitas'],
            '_active_auth_role' => 'civitas',
            'auth_contexts' => $contexts,
        ];

        $this->withSession($session)
            ->get('/auth/logout?role=civitas')
            ->assertRedirectTo('/?beranda=1');
        $this->assertSame($contexts, service('session')->get('auth_contexts'));

        $this->withSession($session)
            ->get('/auth/logout.php?role=civitas')
            ->assertRedirectTo('/?beranda=1');
        $this->assertSame($contexts, service('session')->get('auth_contexts'));
    }

    public function testPostLogoutClearsOnlySubmittedRoleContext(): void
    {
        $contexts = [
            'civitas' => ['npm' => 'T13-CIV'],
            'manager' => ['id' => 101],
        ];
        $session = [
            'auth_role' => 'civitas',
            'user_data' => $contexts['civitas'],
            '_active_auth_role' => 'civitas',
            'auth_contexts' => $contexts,
        ];
        $token = csrf_hash();

        $this->withSession($session)
            ->withHeaders(['Cookie' => 'csrf_cookie_name=' . $token])
            ->post('/auth/logout', [
                'role' => 'civitas',
                csrf_token() => $token,
            ])
            ->assertRedirectTo('/?beranda=1');

        $remainingContexts = service('session')->get('auth_contexts');
        $this->assertArrayNotHasKey('civitas', $remainingContexts);
        $this->assertSame($contexts['manager'], $remainingContexts['manager']);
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
