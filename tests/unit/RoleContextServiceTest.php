<?php

use App\Services\RoleContextService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class RoleContextServiceTest extends CIUnitTestCase
{
    private $sessionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sessionService = service('session');
        $this->sessionService->remove([
            'auth_contexts', 'auth_role', 'user_data', '_active_auth_role',
        ]);
    }

    protected function tearDown(): void
    {
        $this->sessionService->remove([
            'auth_contexts', 'auth_role', 'user_data', '_active_auth_role',
        ]);
        parent::tearDown();
    }

    public function testRoleContextsRemainSeparateWhenActivatingAndClearingOne(): void
    {
        $contexts = new RoleContextService($this->sessionService);
        $contexts->save('civitas', ['npm' => '1001', 'nama' => 'Civitas']);
        $contexts->save('mitra', ['id_mitra' => 'MTR-UP-100001', 'nama' => 'Mitra']);

        self::assertTrue($contexts->activate('civitas'));
        self::assertSame('1001', $contexts->currentUser()['npm']);
        $contexts->clear('civitas');

        self::assertNull($contexts->activeRole());
        self::assertFalse($contexts->activate('civitas'));
        self::assertTrue($contexts->activate('mitra'));
        self::assertSame('MTR-UP-100001', $contexts->currentUser()['id_mitra']);
    }

    public function testLegacyAliasesAreImportedIntoTheRoleMap(): void
    {
        $this->sessionService->set([
            '_active_auth_role' => 'faculty_admin',
            'auth_role' => 'faculty_admin',
            'user_data' => ['id' => 17, 'location_id' => 3],
        ]);
        $contexts = new RoleContextService($this->sessionService);

        self::assertSame(
            ['faculty_admin' => ['id' => 17, 'location_id' => 3]],
            $contexts->synchronize()
        );
        self::assertTrue($contexts->activate('faculty_admin'));
        self::assertSame('faculty_admin', $this->sessionService->get('auth_role'));
    }
}
