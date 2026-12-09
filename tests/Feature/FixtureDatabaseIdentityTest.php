<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FixtureDatabaseIdentityTest extends CIUnitTestCase
{
    public function testAuthenticatedJourneyDatabaseIsTheIsolatedFixture(): void
    {
        $database = config('Database');
        $environmentDatabase = getenv('database.tests.database');
        $this->assertSame(
            'parkirku_ci4_fixture_t14_1',
            $environmentDatabase,
            'The fixture database override was not inherited by the PHPUnit process.',
        );

        $this->assertSame(
            'parkirku_ci4_fixture_t14_1',
            $database->tests['database'] ?? null,
            'The PHPUnit tests database must explicitly select the DBA fixture; env=' . var_export($environmentDatabase, true),
        );
        $this->assertSame('', $database->tests['DBPrefix'] ?? null);

        $this->assertSame('tests', $database->defaultGroup);

        $row = db_connect()->query('SELECT DATABASE() AS selected_database')->getRowArray();

        $this->assertSame(
            'parkirku_ci4_fixture_t14_1',
            $row['selected_database'] ?? null,
            'Stop before any authenticated write unless MySQL confirms the isolated fixture.',
        );
    }

    public function testSyntheticFixtureCredentialHashesMatchProvidedCredentials(): void
    {
        $civitas = db_connect()->table('users_civitas')
            ->where('npm', getenv('PARKIRKU_FIXTURE_CIVITAS_ID'))
            ->get()
            ->getRowArray();
        $mitra = db_connect()->table('users_mitra')
            ->where('id_mitra', getenv('PARKIRKU_FIXTURE_MITRA_ID'))
            ->get()
            ->getRowArray();
        $admin = db_connect()->table('users_admin')
            ->where('username', getenv('PARKIRKU_FIXTURE_MANAGER_USERNAME'))
            ->get()
            ->getRowArray();

        $this->assertNotNull($civitas);
        $this->assertNotNull($mitra);
        $this->assertNotNull($admin);
        $this->assertTrue(password_verify((string) getenv('PARKIRKU_FIXTURE_MEMBER_PASSWORD'), $civitas['password']));
        $this->assertTrue(password_verify((string) getenv('PARKIRKU_FIXTURE_MEMBER_PASSWORD'), $mitra['password']));
        $this->assertTrue(password_verify((string) getenv('PARKIRKU_FIXTURE_ADMIN_PASSWORD'), $admin['password']));
    }

    public function testAuthenticationServicesAcceptSyntheticFixtureAccounts(): void
    {
        $auth = new \App\Services\AuthService();
        $civitas = $auth->loginCivitas([
            'civitas_login_npm' => getenv('PARKIRKU_FIXTURE_CIVITAS_ID'),
            'civitas_login_pass' => getenv('PARKIRKU_FIXTURE_MEMBER_PASSWORD'),
        ]);
        $mitra = $auth->loginMitra([
            'mitra_login_id' => getenv('PARKIRKU_FIXTURE_MITRA_ID'),
            'mitra_login_pass' => getenv('PARKIRKU_FIXTURE_MEMBER_PASSWORD'),
        ]);
        $manager = $auth->loginAdmin([
            'admin_username' => getenv('PARKIRKU_FIXTURE_MANAGER_USERNAME'),
            'admin_password' => getenv('PARKIRKU_FIXTURE_ADMIN_PASSWORD'),
        ]);

        $this->assertArrayHasKey('user', $civitas);
        $this->assertArrayHasKey('user', $mitra);
        $this->assertSame('manager', $manager['role'] ?? null);
    }
}
