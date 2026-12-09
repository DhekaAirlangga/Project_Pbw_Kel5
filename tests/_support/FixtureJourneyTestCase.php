<?php

namespace Tests\Support;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Shared helpers for authenticated feature tests against the isolated fixture.
 *
 * @internal
 */
abstract class FixtureJourneyTestCase extends CIUnitTestCase
{
    protected BaseConnection $fixtureDb;

    protected function setUp(): void
    {
        parent::setUp();

        $database = config('Database');
        $this->assertSame(
            '',
            $database->tests['DBPrefix'] ?? null,
            'The fixture schema uses unprefixed table names; configure database.tests.DBPrefix as empty.',
        );
        $this->fixtureDb = db_connect();
        $identity = $this->fixtureDb
            ->query('SELECT DATABASE() AS selected_database')
            ->getRowArray();

        $this->assertSame(
            'parkirku_ci4_fixture_t14_1',
            $identity['selected_database'] ?? null,
            'No authenticated test may write unless MySQL confirms the isolated fixture.',
        );
        $this->fixtureDb->transBegin();
    }

    protected function tearDown(): void
    {
        if (isset($this->fixtureDb)) {
            while ($this->fixtureDb->transDepth > 0) {
                $this->fixtureDb->transRollback();
            }
        }

        service('session')->destroy();
        parent::tearDown();
    }

    /**
     * Read synthetic fixture credentials from the test process environment.
     */
    protected function fixtureValue(string $key): string
    {
        $value = getenv($key);
        $this->assertNotFalse($value, 'Missing fixture-only environment variable: ' . $key);
        $this->assertNotSame('', $value, 'Empty fixture-only environment variable: ' . $key);

        return (string) $value;
    }

}
