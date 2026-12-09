<?php

use App\Services\ParkingService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ParkingServiceMathTest extends CIUnitTestCase
{
    public function testElapsedTimeRoundsUpWithMinimumOneHour(): void
    {
        self::assertSame(1, ParkingService::durationHours(0));
        self::assertSame(1, ParkingService::durationHours(3600));
        self::assertSame(2, ParkingService::durationHours(3601));
        self::assertSame(2, ParkingService::durationHours(7200));
    }

    public function testParkingRatesAndTenHourDiscountArePreserved(): void
    {
        self::assertSame(4000, ParkingService::parkingCost('Motor', 2, 'mitra'));
        self::assertSame(10000, ParkingService::parkingCost('Mobil', 2, 'mitra'));
        self::assertSame(18000, ParkingService::parkingCost('Motor', 10, 'mitra'));
        self::assertSame(45000, ParkingService::parkingCost('Mobil', 10, 'mitra'));
        self::assertSame(0, ParkingService::parkingCost('Motor', 2, 'civitas'));
        self::assertSame(0, ParkingService::parkingCost('Mobil', 10, 'civitas'));
    }
}
