<?php

namespace Tests\Unit;

use App\Libraries\Booking\BookingService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Destinations;

class BudgetPlannerServiceTest extends CIUnitTestCase
{
    public function testEveryDestinationHasMinimumBudget()
    {
        $config = new Destinations();

        foreach ($config->list as $name => $meta) {
            $minDaily = Destinations::getMinBudgetPerDay($name);
            $this->assertGreaterThanOrEqual(200000, $minDaily);
            $this->assertArrayHasKey('min_budget_per_day', $meta);
            $this->assertArrayHasKey('min_lodging_per_night', $meta);
        }

        // Custom city lookup and fallback
        $this->assertSame(200000, Destinations::getMinBudgetPerDay('Depok'));
        $this->assertSame(1500000, Destinations::getMinBudgetPerDay('Raja Ampat'));
        $this->assertGreaterThan(0, Destinations::getMinBudgetPerDay('Kota Unlisted Test'));
    }

    public function testRecommendByBudgetScoresAndSortsAffordableFirst()
    {
        // Budget 2.000.000 for 3 days x 2 people = 333.333/pax/day
        // Yogyakarta (250k min -> 1.5M) fits, Malang/Danau Toba (300k -> 1.8M) fit; Raja Ampat (1.5M -> 9M) does not.
        $recs = Destinations::recommendByBudget(2000000, 3, 2);

        $this->assertCount(8, $recs);
        $this->assertTrue($recs[0]['is_affordable']);

        $byName = [];
        foreach ($recs as $r) {
            $byName[$r['name']] = $r;
        }

        $this->assertTrue($byName['Yogyakarta']['is_affordable']);
        $this->assertSame(0, $byName['Yogyakarta']['budget_gap']);
        $this->assertFalse($byName['Raja Ampat']['is_affordable']);
        $this->assertSame(7000000, $byName['Raja Ampat']['budget_gap']);
    }

    public function testBookingServiceProvidesNumericPricesAndBudgetFitSorting()
    {
        $booking = new class extends BookingService {
            public function __construct()
            {
                // Skip network key so offline presets run deterministically in unit tests
                $this->apiKey  = '';
                $this->apiHost = '';
            }
        };

        $hotels = $booking->getHotelsForBudget('Yogyakarta', '2026-12-10', '2026-12-13', 1000000, 2, 6);

        $this->assertNotEmpty($hotels);
        foreach ($hotels as $h) {
            $this->assertGreaterThan(0, $h['price']);
            $this->assertArrayHasKey('fits_budget', $h);
            $this->assertArrayHasKey('total_stay_price', $h);
        }

        // First hotel returned must fit within Rp 1.000.000 for 2 nights
        $this->assertTrue($hotels[0]['fits_budget']);
        $this->assertLessThanOrEqual(1000000, $hotels[0]['total_stay_price']);
    }

    public function testBookingServiceBuildPropertyUrlIncludesDatesHotelAndAdults()
    {
        // Single-day trip (same check-in and check-out date) must bump checkout by +1 day
        $singleDayUrl = BookingService::buildPropertyUrl(
            'Homestay Nyaman Lombok',
            'Lombok',
            '2026-12-20',
            '2026-12-20',
            2
        );

        $this->assertStringStartsWith('https://www.booking.com/searchresults.html?', $singleDayUrl);
        parse_str((string) parse_url($singleDayUrl, PHP_URL_QUERY), $singleParams);

        $this->assertStringContainsString('Homestay Nyaman Lombok', $singleParams['ss'] ?? '');
        $this->assertStringContainsString('Lombok', $singleParams['ss'] ?? '');
        $this->assertSame('2026-12-20', $singleParams['checkin'] ?? '');
        $this->assertSame('2026-12-21', $singleParams['checkout'] ?? '');
        $this->assertSame('2', $singleParams['group_adults'] ?? '');
        $this->assertSame('1', $singleParams['no_rooms'] ?? '');

        // Multi-day stay keeps explicit checkout date and adult count
        $multiDayUrl = BookingService::buildPropertyUrl(
            'Hotel Tentrem',
            'Yogyakarta',
            '2026-12-20',
            '2026-12-23',
            4
        );
        parse_str((string) parse_url($multiDayUrl, PHP_URL_QUERY), $multiParams);

        $this->assertSame('2026-12-20', $multiParams['checkin'] ?? '');
        $this->assertSame('2026-12-23', $multiParams['checkout'] ?? '');
        $this->assertSame('4', $multiParams['group_adults'] ?? '');
    }
}
