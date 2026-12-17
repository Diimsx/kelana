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
                // Skip network key so offline curated verified Booking.com catalog runs deterministically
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
            $this->assertTrue(BookingService::isValidBookingPropertyUrl((string) ($h['link'] ?? '')));
        }

        // First hotel returned must fit within Rp 1.000.000 for 2 nights
        $this->assertTrue($hotels[0]['fits_budget']);
        $this->assertLessThanOrEqual(1000000, $hotels[0]['total_stay_price']);

        // Unlisted destination without API key returns empty list instead of inventing non-Booking.com hotels
        $this->assertSame([], $booking->getHotelsForBudget('Kota Fiktif Tidak Terdaftar', '2026-12-10', '2026-12-12', 1000000, 2, 6));
    }

    public function testBookingServiceBuildPropertyUrlIncludesDatesHotelAndAdults()
    {
        // Canonical verified Booking.com property URL is preserved with clean stay params & single-day checkout +1 day
        $directPropertyUrl = BookingService::buildPropertyUrl(
            'Sammy Cottage Senggigi',
            'Lombok',
            '2026-12-20',
            '2026-12-20',
            2,
            'https://www.booking.com/hotel/id/sammy-cottage-senggigi.html?srepoch=999999&matching_block_id=123'
        );

        $this->assertStringStartsWith('https://www.booking.com/hotel/id/sammy-cottage-senggigi.html?', $directPropertyUrl);
        $this->assertStringNotContainsString('srepoch', $directPropertyUrl);
        parse_str((string) parse_url($directPropertyUrl, PHP_URL_QUERY), $directParams);

        $this->assertSame('2026-12-20', $directParams['checkin'] ?? '');
        $this->assertSame('2026-12-21', $directParams['checkout'] ?? '');
        $this->assertSame('2', $directParams['group_adults'] ?? '');
        $this->assertSame('1', $directParams['no_rooms'] ?? '');
        $this->assertSame('IDR', $directParams['selected_currency'] ?? '');

        // Fallback destination/hotel search when no concrete property URL exists still pre-fills hotel, dates, adults
        $searchUrl = BookingService::buildPropertyUrl(
            'The Phoenix Hotel Yogyakarta',
            'Yogyakarta',
            '2026-12-20',
            '2026-12-23',
            4
        );
        $this->assertStringStartsWith('https://www.booking.com/searchresults.html?', $searchUrl);
        parse_str((string) parse_url($searchUrl, PHP_URL_QUERY), $searchParams);

        $this->assertStringContainsString('The Phoenix Hotel Yogyakarta', $searchParams['ss'] ?? '');
        $this->assertSame('2026-12-20', $searchParams['checkin'] ?? '');
        $this->assertSame('2026-12-23', $searchParams['checkout'] ?? '');
        $this->assertSame('4', $searchParams['group_adults'] ?? '');

        // URL validator checks strict Booking.com /hotel/<cc>/<slug> structure
        $this->assertTrue(BookingService::isValidBookingPropertyUrl('https://www.booking.com/hotel/id/eastparc-yogyakarta.html?checkin=2026-12-20'));
        $this->assertFalse(BookingService::isValidBookingPropertyUrl('https://www.booking.com/searchresults.html?ss=Lombok'));
        $this->assertFalse(BookingService::isValidBookingPropertyUrl('https://www.booking.com/'));
        $this->assertFalse(BookingService::isValidBookingPropertyUrl('https://evil-hotel.example.com/hotel/id/fake.html'));
    }

    public function testBmkgForecastMarksLongRangeDatesBeyondThreeDays()
    {
        $bmkg = new class extends \App\Libraries\Bmkg\BmkgWeatherService {
            protected function fetchFromBmkg(string $adm4): ?array
            {
                return null;
            }
        };

        $shortRange = $bmkg->getForecast('Bali', 2, date('Y-m-d', strtotime('+1 day')));
        $this->assertFalse($shortRange['is_long_range']);
        $this->assertNull($shortRange['accuracy_note']);

        $longRange = $bmkg->getForecast('Bali', 2, date('Y-m-d', strtotime('+30 days')));
        $this->assertTrue($longRange['is_long_range']);
        $this->assertSame(30, $longRange['lead_days']);
        $this->assertNotEmpty($longRange['accuracy_note']);
        $this->assertStringContainsString('H+3', (string) $longRange['accuracy_note']);
    }
}
