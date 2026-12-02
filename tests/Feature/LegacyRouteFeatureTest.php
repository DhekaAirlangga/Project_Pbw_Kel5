<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class LegacyRouteFeatureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testPublicCanonicalAndLegacyEntriesRenderOrRedirect(): void
    {
        foreach ([
            '/' => 200,
            '/auth/civitas' => 200,
            '/auth/mitra' => 200,
            '/auth/admin' => 200,
            '/auth/login_civitas.php' => 200,
            '/auth/login_mitra.php' => 200,
            '/auth/login_admin.php' => 200,
            '/tools/tes_functions.php' => 200,
        ] as $path => $expected) {
            $this->assertSame($expected, $this->get($path)->response()->getStatusCode(), $path);
        }

        foreach ([
            '/dashboard/dashboard_civitas.php',
            '/dashboard/dashboard_mitra.php',
            '/dashboard/dashboard_admin.php',
            '/dashboard/dashboard_manager.php',
            '/dashboard/laporan.php',
        ] as $path) {
            $this->assertSame(302, $this->get($path)->response()->getStatusCode(), $path);
        }
    }
}
