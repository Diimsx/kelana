<?php

namespace App\Libraries\Booking;

use Config\Services;

class BookingService
{
    protected string $apiKey;
    protected string $apiHost;
    protected string $baseUrl = 'https://booking-live-api.p.rapidapi.com';

    public function __construct()
    {
        $this->apiKey  = (string) (env('rapidapi.booking.key') ?: getenv('rapidapi.booking.key') ?: 'd9b9b5d0f4msha0fcd995ec1b1dcp1a2227jsn1f9b385796cc');
        $this->apiHost = (string) (env('rapidapi.booking.host') ?: getenv('rapidapi.booking.host') ?: 'booking-live-api.p.rapidapi.com');
    }

    /**
     * Search live hotels on Booking.com for a given destination and stay dates.
     *
     * @param string $destination City or destination name (e.g. "Bali", "Yogyakarta")
     * @param string|null $checkinDate  Format: YYYY-MM-DD
     * @param string|null $checkoutDate Format: YYYY-MM-DD
     * @param int $limit Maximum hotels to return
     * @return array
     */
    public function getHotels(string $destination, ?string $checkinDate = null, ?string $checkoutDate = null, int $limit = 6): array
    {
        $cleanDest = trim(preg_replace('/[,(].*$/', '', $destination));
        if (empty($cleanDest)) {
            $cleanDest = 'Indonesia';
        }

        // Default dates if null or invalid
        $today = date('Y-m-d');
        if (empty($checkinDate) || strtotime($checkinDate) < strtotime($today)) {
            $checkinDate = date('Y-m-d', strtotime('+7 days'));
        }
        if (empty($checkoutDate) || strtotime($checkoutDate) <= strtotime($checkinDate)) {
            $checkoutDate = date('Y-m-d', strtotime($checkinDate . ' +3 days'));
        }

        // Cache 12 hours to conserve RapidAPI quota
        $cacheKey = 'booking_hotels_' . md5(strtolower($cleanDest) . "_{$checkinDate}_{$checkoutDate}");
        try {
            $cached = cache($cacheKey);
            if (! empty($cached) && is_array($cached)) {
                return array_slice($cached, 0, $limit);
            }
        } catch (\Throwable $e) {
            // cache driver fallback
        }

        if (empty($this->apiKey)) {
            return $this->getFallbackHotels($cleanDest, $checkinDate, $checkoutDate, $limit);
        }

        try {
            $client = Services::curlrequest([
                'base_uri' => $this->baseUrl,
                'timeout'  => 12,
                'headers'  => [
                    'Content-Type'    => 'application/json',
                    'x-rapidapi-host' => $this->apiHost,
                    'x-rapidapi-key'  => $this->apiKey,
                ],
            ]);

            $response = $client->post('/search', [
                'json' => [
                    'destination'   => $cleanDest,
                    'checkin_date'  => $checkinDate,
                    'checkout_date' => $checkoutDate,
                ],
                'http_errors' => false,
            ]);

            $status = $response->getStatusCode();
            if ($status === 200) {
                $body = json_decode($response->getBody(), true);
                $properties = $body['properties'] ?? [];

                if (! empty($properties) && is_array($properties)) {
                    $hotels = [];
                    foreach ($properties as $p) {
                        $hotels[] = [
                            'name'          => (string) ($p['name'] ?? 'Hotel'),
                            'price_string'  => (string) ($p['price_string'] ?? 'IDR ' . number_format($p['price'] ?? 0, 0, ',', '.')),
                            'price'         => (float) ($p['price'] ?? 0),
                            'review_score'  => (float) ($p['review_score'] ?? 8.0),
                            'review_count'  => (int) ($p['review_count'] ?? 0),
                            'room_type'     => (string) ($p['room_type'] ?? 'Standard Room'),
                            'location'      => (string) ($p['location'] ?? $cleanDest),
                            'image_url'     => (string) ($p['image_url'] ?? base_url('img/destinations/yogyakarta.jpg')),
                            'link'          => (string) ($p['link'] ?? 'https://www.booking.com/searchresults.html?ss=' . urlencode($cleanDest)),
                            'is_live'       => true,
                        ];
                    }

                    try {
                        cache()->save($cacheKey, $hotels, 43200); // 12 hours
                    } catch (\Throwable $ce) {}

                    return array_slice($hotels, 0, $limit);
                }
            } else {
                log_message('warning', "BookingService RapidAPI returned status {$status}: " . substr($response->getBody(), 0, 200));
            }
        } catch (\Throwable $e) {
            log_message('error', 'BookingService Exception: ' . $e->getMessage());
        }

        return $this->getFallbackHotels($cleanDest, $checkinDate, $checkoutDate, $limit);
    }

    /**
     * Fallback hotel data when API is offline or quota reached.
     */
    protected function getFallbackHotels(string $destination, string $checkinDate, string $checkoutDate, int $limit): array
    {
        $dLower = strtolower($destination);

        $presets = [
            'bali' => [
                ['name' => 'Mercure Kuta Beach Bali', 'price_string' => 'Rp 950.000 / malam', 'review_score' => 8.4, 'review_count' => 1240, 'room_type' => 'Superior Double Room', 'location' => 'Pantai Kuta, Bali', 'image' => 'bali.jpg'],
                ['name' => 'The Stones Hotel Legian', 'price_string' => 'Rp 1.850.000 / malam', 'review_score' => 9.0, 'review_count' => 890, 'room_type' => 'Deluxe Pool View', 'location' => 'Legian, Bali', 'image' => 'bali.jpg'],
                ['name' => 'Ubud Green Resort Villas', 'price_string' => 'Rp 1.450.000 / malam', 'review_score' => 9.2, 'review_count' => 610, 'room_type' => 'One Bedroom Villa', 'location' => 'Ubud, Bali', 'image' => 'bali.jpg'],
                ['name' => 'Sanur Paradise Plaza Suites', 'price_string' => 'Rp 780.000 / malam', 'review_score' => 8.2, 'review_count' => 430, 'room_type' => 'Suite 1 Bed', 'location' => 'Sanur, Bali', 'image' => 'bali.jpg'],
            ],
            'jogja' => [
                ['name' => 'The Phoenix Hotel Yogyakarta - MGallery', 'price_string' => 'Rp 1.150.000 / malam', 'review_score' => 8.8, 'review_count' => 1840, 'room_type' => 'Superior Heritage Room', 'location' => 'Malioboro, Yogyakarta', 'image' => 'yogyakarta.jpg'],
                ['name' => 'Eastparc Hotel Yogyakarta', 'price_string' => 'Rp 1.350.000 / malam', 'review_score' => 9.3, 'review_count' => 2100, 'room_type' => 'Deluxe Garden Room', 'location' => 'Depok, Sleman', 'image' => 'yogyakarta.jpg'],
                ['name' => 'Grand Ambarrukmo Yogyakarta', 'price_string' => 'Rp 820.000 / malam', 'review_score' => 8.7, 'review_count' => 950, 'room_type' => 'Deluxe Double', 'location' => 'Caturtunggal, Yogyakarta', 'image' => 'yogyakarta.jpg'],
                ['name' => 'ARTOTEL Suites Bianti Yogyakarta', 'price_string' => 'Rp 980.000 / malam', 'review_score' => 8.9, 'review_count' => 740, 'room_type' => 'Art Studio King', 'location' => 'Gondokusuman, Yogyakarta', 'image' => 'yogyakarta.jpg'],
            ],
            'bandung' => [
                ['name' => 'Padma Hotel Bandung', 'price_string' => 'Rp 1.950.000 / malam', 'review_score' => 9.4, 'review_count' => 3100, 'room_type' => 'Hillside Deluxe Room', 'location' => 'Ciumbuleuit, Bandung', 'image' => 'bandung.jpg'],
                ['name' => 'The Papandayan Hotel', 'price_string' => 'Rp 880.000 / malam', 'review_score' => 8.6, 'review_count' => 1400, 'room_type' => 'Classic King Room', 'location' => 'Lengkong, Bandung', 'image' => 'bandung.jpg'],
                ['name' => 'Art Deco Luxury Hotel & Residence', 'price_string' => 'Rp 760.000 / malam', 'review_score' => 8.5, 'review_count' => 920, 'room_type' => 'Premier Room', 'location' => 'Cidadap, Bandung', 'image' => 'bandung.jpg'],
            ],
            'bajo' => [
                ['name' => 'AYANA Komodo Waecicu Beach', 'price_string' => 'Rp 3.200.000 / malam', 'review_score' => 9.5, 'review_count' => 780, 'room_type' => 'Full Ocean View Room', 'location' => 'Pantai Waecicu, Labuan Bajo', 'image' => 'labuan-bajo.jpg'],
                ['name' => 'Plataran Komodo Resort & Spa', 'price_string' => 'Rp 4.100.000 / malam', 'review_score' => 9.6, 'review_count' => 520, 'room_type' => 'Deluxe Beachfront Villa', 'location' => 'Labuan Bajo', 'image' => 'labuan-bajo.jpg'],
                ['name' => 'Sylvia Resort Komodo', 'price_string' => 'Rp 650.000 / malam', 'review_score' => 7.8, 'review_count' => 310, 'room_type' => 'Standard Twin Room', 'location' => 'Labuan Bajo', 'image' => 'labuan-bajo.jpg'],
            ],
        ];

        $matched = null;
        foreach ($presets as $k => $list) {
            if (str_contains($dLower, $k)) {
                $matched = $list;
                break;
            }
        }

        if (! $matched) {
            $destImages = ['bali.jpg', 'yogyakarta.jpg', 'bandung.jpg', 'labuan-bajo.jpg', 'malang.jpg', 'danau-toba.jpg'];
            $img = $destImages[abs(crc32($destination)) % count($destImages)];
            $matched = [
                ['name' => "Grand {$destination} Boutique Hotel", 'price_string' => 'Rp 650.000 / malam', 'review_score' => 8.5, 'review_count' => 320, 'room_type' => 'Deluxe King Room', 'location' => "Pusat Kota {$destination}", 'image' => $img],
                ['name' => "Santika Premiere {$destination}", 'price_string' => 'Rp 850.000 / malam', 'review_score' => 8.8, 'review_count' => 610, 'room_type' => 'Executive Room', 'location' => "Kawasan Wisata {$destination}", 'image' => $img],
                ['name' => "Oasis Resort & Spa {$destination}", 'price_string' => 'Rp 1.100.000 / malam', 'review_score' => 9.0, 'review_count' => 450, 'room_type' => 'Garden Villa', 'location' => "Pinggir Kota {$destination}", 'image' => $img],
            ];
        }

        $hotels = [];
        foreach ($matched as $h) {
            $hotels[] = [
                'name'         => $h['name'],
                'price_string' => $h['price_string'],
                'price'        => 0,
                'review_score' => $h['review_score'],
                'review_count' => $h['review_count'],
                'room_type'    => $h['room_type'],
                'location'     => $h['location'],
                'image_url'    => base_url('img/destinations/' . $h['image']),
                'link'         => 'https://www.booking.com/searchresults.html?ss=' . urlencode($destination),
                'is_live'      => false,
            ];
        }

        return array_slice($hotels, 0, $limit);
    }
}
