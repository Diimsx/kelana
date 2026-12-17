<?php

namespace App\Libraries\Booking;

use Config\Destinations;
use Config\Services;

class BookingService
{
    protected string $apiKey;
    protected string $apiHost;
    protected string $baseUrl = 'https://booking-live-api.p.rapidapi.com';

    public function __construct()
    {
        $this->apiKey  = (string) (env('rapidapi.booking.key') ?: getenv('rapidapi.booking.key') ?: '');
        $this->apiHost = (string) (env('rapidapi.booking.host') ?: getenv('rapidapi.booking.host') ?: 'booking-live-api.p.rapidapi.com');
    }

    /**
     * Search live hotels on Booking.com for a given destination and stay dates.
     * Only properties with valid Booking.com property links are returned.
     */
    public function getHotels(string $destination, ?string $checkinDate = null, ?string $checkoutDate = null, int $limit = 6, int $adults = 2): array
    {
        $cleanDest = trim(preg_replace('/[,(].*$/', '', $destination));
        if (empty($cleanDest)) {
            $cleanDest = 'Indonesia';
        }

        $today = date('Y-m-d');
        if (empty($checkinDate) || strtotime($checkinDate) < strtotime($today)) {
            $checkinDate = date('Y-m-d', strtotime('+7 days'));
        }
        if (empty($checkoutDate) || strtotime($checkoutDate) <= strtotime($checkinDate)) {
            $checkoutDate = date('Y-m-d', strtotime($checkinDate . ' +1 day'));
        }

        $adults = max(1, min(10, $adults));

        // Cache 12 hours to conserve RapidAPI quota
        $cacheKey = 'booking_hotels_' . md5(strtolower($cleanDest) . "_{$checkinDate}_{$checkoutDate}");
        try {
            $cached = cache($cacheKey);
            if (! empty($cached) && is_array($cached)) {
                $normalizedCached = [];
                foreach ($cached as $item) {
                    if (empty($item['name'])) {
                        continue;
                    }
                    $rawLink = (string) ($item['link'] ?? '');
                    if (! self::isValidBookingPropertyUrl($rawLink)) {
                        // Ignore stale or unverified entries lacking a concrete Booking.com property page
                        continue;
                    }
                    $item['link'] = self::buildPropertyUrl(
                        (string) $item['name'],
                        $cleanDest,
                        $checkinDate,
                        $checkoutDate,
                        $adults,
                        $rawLink
                    );
                    $normalizedCached[] = $item;
                }
                if (! empty($normalizedCached)) {
                    return array_slice($normalizedCached, 0, $limit);
                }
            }
        } catch (\Throwable $e) {
            // cache driver fallback
        }

        if (empty($this->apiKey)) {
            return $this->getFallbackHotels($cleanDest, $checkinDate, $checkoutDate, $limit, $adults);
        }

        try {
            $client = Services::curlrequest([
                'base_uri' => $this->baseUrl,
                'timeout'  => 25,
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
                    'currency'      => 'IDR',
                    'adults'        => $adults,
                    'rooms'         => 1,
                ],
                'http_errors' => false,
            ]);

            $status = $response->getStatusCode();
            if ($status === 200) {
                $body = json_decode($response->getBody(), true);
                $properties = $body['properties'] ?? [];

                if (! empty($properties) && is_array($properties)) {
                    $stayNights = max(1, (int) round((strtotime($checkoutDate) - strtotime($checkinDate)) / 86400));
                    $hotels = [];

                    foreach ($properties as $p) {
                        $name = trim((string) ($p['name'] ?? ''));
                        $rawLink = trim((string) ($p['link'] ?? ''));
                        if ($name === '' || ! self::isValidBookingPropertyUrl($rawLink)) {
                            continue;
                        }

                        $apiNights = max(1, (int) ($p['nights'] ?? $stayNights));
                        $rawStr = (string) ($p['price_string'] ?? '');
                        $rawPrice = (int) round((float) ($p['price'] ?? 0));
                        if ($rawPrice <= 0 && $rawStr !== '') {
                            $rawPrice = $this->parsePriceInt($rawStr);
                        }

                        // RapidAPI defaults to US$ when currency isn't echoed in IDR; convert to IDR
                        if (stripos($rawStr, 'US$') !== false || (str_contains($rawStr, '$') && $rawPrice > 0 && $rawPrice < 10000)) {
                            $rawPrice *= 16000;
                        }

                        // RapidAPI returns total stay price across apiNights; derive nightly rate
                        $nightlyPrice = $rawPrice > 0 ? (int) round($rawPrice / $apiNights) : 0;
                        if ($nightlyPrice <= 0) {
                            continue;
                        }

                        $hotels[] = [
                            'name'          => $name,
                            'price_string'  => 'Rp ' . number_format($nightlyPrice, 0, ',', '.') . ' / malam',
                            'price'         => $nightlyPrice,
                            'review_score'  => (float) ($p['review_score'] ?? 8.0),
                            'review_count'  => (int) ($p['review_count'] ?? 0),
                            'room_type'     => (string) ($p['room_type'] ?? 'Standard Room'),
                            'location'      => (string) ($p['location'] ?? $cleanDest),
                            'image_url'     => (string) ($p['image_url'] ?? Destinations::getPhoto($cleanDest)),
                            'link'          => self::buildPropertyUrl($name, $cleanDest, $checkinDate, $checkoutDate, $adults, $rawLink),
                            'is_live'       => true,
                        ];
                    }

                    if (! empty($hotels)) {
                        try {
                            cache()->save($cacheKey, $hotels, 43200); // 12 hours
                        } catch (\Throwable $ce) {}

                        return array_slice($hotels, 0, $limit);
                    }
                }
            } else {
                log_message('warning', "BookingService RapidAPI returned status {$status}: " . substr($response->getBody(), 0, 200));
            }
        } catch (\Throwable $e) {
            log_message('error', 'BookingService Exception: ' . $e->getMessage());
        }

        return $this->getFallbackHotels($cleanDest, $checkinDate, $checkoutDate, $limit, $adults);
    }

    /**
     * Check whether a URL points to an actual Booking.com property page (/hotel/...).
     */
    public static function isValidBookingPropertyUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        return (bool) preg_match('#^https?://(?:www\.)?booking\.com/hotel/[a-z]{2}/[^/?\#]+#i', trim($url));
    }

    /**
     * Build a clean Booking.com property checkout link (preserving direct /hotel/<cc>/<slug>.html
     * when verified, or scoped searchresults.html when searching by hotel/destination) with valid
     * check-in/check-out dates, adult count, and IDR currency.
     */
    public static function buildPropertyUrl(
        string $hotelName,
        string $destination,
        ?string $checkinDate = null,
        ?string $checkoutDate = null,
        int $adults = 2,
        ?string $propertyUrl = null
    ): string {
        $cleanDest = trim(preg_replace('/[,(].*$/', '', $destination)) ?: 'Indonesia';
        $today = date('Y-m-d');
        if (empty($checkinDate) || strtotime($checkinDate) < strtotime($today)) {
            $checkinDate = date('Y-m-d', strtotime('+7 days'));
        }
        if (empty($checkoutDate) || strtotime($checkoutDate) <= strtotime($checkinDate)) {
            $checkoutDate = date('Y-m-d', strtotime($checkinDate . ' +1 day'));
        }

        $stayParams = [
            'checkin'           => $checkinDate,
            'checkout'          => $checkoutDate,
            'group_adults'      => max(1, min(10, $adults)),
            'no_rooms'          => 1,
            'selected_currency' => 'IDR',
        ];

        // If we already have a verified Booking.com hotel page (/hotel/id/...html), keep that canonical path
        // and strip ephemeral search-session parameters (srepoch, srpvid, matching_block_id) so links remain valid.
        if (self::isValidBookingPropertyUrl($propertyUrl)) {
            $base = (string) strtok(trim((string) $propertyUrl), '?');
            return $base . '?' . http_build_query($stayParams);
        }

        $query = trim($hotelName);
        if ($query !== '' && stripos($query, $cleanDest) === false) {
            $query .= ', ' . $cleanDest;
        } elseif ($query === '') {
            $query = $cleanDest;
        }

        return 'https://www.booking.com/searchresults.html?' . http_build_query(array_merge([
            'ss' => $query,
        ], $stayParams));
    }

    /**
     * Get hotels enriched with stay total and budget fit evaluation, sorted affordable first.
     *
     * @return list<array<string, mixed>>
     */
    public function getHotelsForBudget(string $destination, ?string $checkinDate = null, ?string $checkoutDate = null, int $availableLodgingBudget = 0, int $nights = 1, int $limit = 6, int $adults = 2): array
    {
        $nights = max(1, min(7, $nights));
        $effectiveCheckout = $checkoutDate;
        if (! empty($checkinDate) && (empty($effectiveCheckout) || strtotime($effectiveCheckout) <= strtotime($checkinDate))) {
            $effectiveCheckout = date('Y-m-d', strtotime($checkinDate . " +{$nights} days"));
        }
        $hotels = $this->getHotels($destination, $checkinDate, $effectiveCheckout, max($limit, 8), $adults);

        foreach ($hotels as &$h) {
            $nightly = (int) ($h['price'] ?? 0);
            if ($nightly <= 0 && ! empty($h['price_string'])) {
                $nightly = $this->parsePriceInt((string) $h['price_string']);
            }
            $h['price'] = $nightly;
            $h['nights'] = $nights;
            $h['total_stay_price'] = $nightly * $nights;
            $h['link'] = self::buildPropertyUrl(
                (string) ($h['name'] ?? ''),
                $destination,
                $checkinDate,
                $effectiveCheckout,
                $adults,
                (string) ($h['link'] ?? '')
            );

            if ($availableLodgingBudget > 0) {
                $h['fits_budget'] = $h['total_stay_price'] <= $availableLodgingBudget;
                $h['over_budget_amount'] = max(0, $h['total_stay_price'] - $availableLodgingBudget);
            } else {
                $h['fits_budget'] = false;
                $h['over_budget_amount'] = $h['total_stay_price'];
            }
        }
        unset($h);

        usort($hotels, static function (array $a, array $b): int {
            if ($a['fits_budget'] !== $b['fits_budget']) {
                return $a['fits_budget'] ? -1 : 1;
            }
            if ($a['fits_budget']) {
                return $b['review_score'] <=> $a['review_score'];
            }
            return $a['total_stay_price'] <=> $b['total_stay_price'];
        });

        return array_slice($hotels, 0, $limit);
    }

    /**
     * Parse numeric IDR price from formatted strings like "Rp 950.000 / malam".
     */
    public function parsePriceInt(string $priceString): int
    {
        if (preg_match('/(\d[\d\.,]*)/', $priceString, $m)) {
            $digits = preg_replace('/[^\d]/', '', $m[1]);
            return (int) $digits;
        }
        return 0;
    }

    /**
     * Curated catalog of real, verified Booking.com properties used when the live API is unreachable or rate-limited.
     * Unlisted destinations return [] rather than inventing non-existent hotel names.
     */
    protected function getFallbackHotels(string $destination, string $checkinDate, string $checkoutDate, int $limit, int $adults = 2): array
    {
        $dLower = strtolower($destination);

        $presets = [
            'bali' => [
                [
                    'name'         => 'Kayana Homestay Ubud',
                    'price'        => 224700,
                    'review_score' => 9.4,
                    'review_count' => 112,
                    'room_type'    => 'Twin Room',
                    'location'     => 'Peliatan, Ubud, Bali',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/945030055.webp?k=c4f7b86b5b643997e2dd758841f723685397d1d4d5c62c663225231801d47b0c&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/kayana-homestay-ubud.html',
                ],
                [
                    'name'         => 'Asta House',
                    'price'        => 270000,
                    'review_score' => 8.6,
                    'review_count' => 2449,
                    'room_type'    => 'Deluxe Double Room',
                    'location'     => 'Kuta, Bali',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/81713578.webp?k=0517d36461c3ca197a9d8a96292848079d65751e16ec06f3d2d3ec1a118666cc&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/asta-house.html',
                ],
                [
                    'name'         => 'Ulu Bali Homestay',
                    'price'        => 291200,
                    'review_score' => 8.8,
                    'review_count' => 530,
                    'room_type'    => 'Budget Double Room',
                    'location'     => 'Bukit, Jimbaran, Bali',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/908489167.webp?k=237fb4443f4b7278947b6ce1375e70c860e6323aa6e82cf21347730737f5930a&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/ulu-bali-homestay.html',
                ],
                [
                    'name'         => 'Kuta Central Park Hotel',
                    'price'        => 381195,
                    'review_score' => 8.2,
                    'review_count' => 503,
                    'room_type'    => 'Standard Double or Twin Room',
                    'location'     => 'Raya Kuta, Bali',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/23023644.webp?k=29e48a59f40f58cbc2b62c8ecbd88e52864af37ddd653eb4ad36957fbdd88297&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/kuta-central-park.html',
                ],
                [
                    'name'         => 'Mercure Kuta Bali',
                    'price'        => 950000,
                    'review_score' => 8.4,
                    'review_count' => 1240,
                    'room_type'    => 'Superior Room',
                    'location'     => 'Pantai Kuta, Bali',
                    'image'        => 'bali.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/mercure-kuta-bali.html',
                ],
                [
                    'name'         => 'The Stones Hotel - Legian Bali',
                    'price'        => 1850000,
                    'review_score' => 9.0,
                    'review_count' => 890,
                    'room_type'    => 'Deluxe Room Pool View',
                    'location'     => 'Legian, Bali',
                    'image'        => 'bali.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-stones-hotel-legian-bali.html',
                ],
            ],
            'jogja' => [
                [
                    'name'         => 'Among Rogo Syariah',
                    'price'        => 120273,
                    'review_score' => 7.8,
                    'review_count' => 64,
                    'room_type'    => 'Deluxe Double Room',
                    'location'     => 'Umbulharjo, Yogyakarta',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/741100493.webp?k=604ce480915854295612aa7e02d4f5b7f148a6fe6188e139cdf9ce7ab616a25f&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/madani-syariah-yogyakarta-kota-yogyakarta1.html',
                ],
                [
                    'name'         => 'The Patio Yogya',
                    'price'        => 320000,
                    'review_score' => 8.9,
                    'review_count' => 630,
                    'room_type'    => 'Budget Double Room',
                    'location'     => 'Kraton, Yogyakarta',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/91893748.webp?k=8bdf62af1418aeb98b7b258fefe5dc2f647c4b96c49fb4a2a23b9bfe9d6edc9a&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-patio-yogya.html',
                ],
                [
                    'name'         => "D'Mangkuyudan Luxury Guest House",
                    'price'        => 360966,
                    'review_score' => 9.5,
                    'review_count' => 145,
                    'room_type'    => 'Standard Double Room',
                    'location'     => 'Mantrijeron, Yogyakarta',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/859213093.webp?k=79271364731768bf3efcd31710b4dab72e5edc7bbe8b0e9bee6ee37f33ffd92c&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/d-mangkuyudan-luxury-guest-house.html',
                ],
                [
                    'name'         => 'Adhisthana Hotel Yogyakarta',
                    'price'        => 475501,
                    'review_score' => 8.7,
                    'review_count' => 1270,
                    'room_type'    => 'Deluxe Double Room Upper Floor',
                    'location'     => 'Prawirotaman, Yogyakarta',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/216160365.webp?k=da6f9c2d828c8b3c77fe671aa026ac71294ac3a3e8625fbeeefb53c90f3aebc6&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/adhisthana-yogyakarta.html',
                ],
                [
                    'name'         => 'The Phoenix Hotel Yogyakarta',
                    'price'        => 1150000,
                    'review_score' => 8.8,
                    'review_count' => 1840,
                    'room_type'    => 'Superior Heritage Room',
                    'location'     => 'Malioboro, Yogyakarta',
                    'image'        => 'yogyakarta.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-phoenix-yogyakarta.html',
                ],
                [
                    'name'         => 'Eastparc Hotel Yogyakarta',
                    'price'        => 1350000,
                    'review_score' => 9.3,
                    'review_count' => 2100,
                    'room_type'    => 'Deluxe Garden Room',
                    'location'     => 'Depok, Sleman, Yogyakarta',
                    'image'        => 'yogyakarta.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html',
                ],
            ],
            'bandung' => [
                [
                    'name'         => 'Hotel O Pasteur Near Nuart Sculpture Park',
                    'price'        => 138690,
                    'review_score' => 7.5,
                    'review_count' => 52,
                    'room_type'    => 'Standard Double Room',
                    'location'     => 'Sukajadi, Bandung',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/668083909.webp?k=a5949a16c2753147100d43bc167c08ee4d2dbea46e42dbeccf112724df3281cd&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/oyo-1754-maleo-exclusive-residence.html',
                ],
                [
                    'name'         => 'Collection O Cihampelas Near Ciwalk',
                    'price'        => 200330,
                    'review_score' => 7.6,
                    'review_count' => 118,
                    'room_type'    => 'Standard Double Room',
                    'location'     => 'Cihampelas, Bandung',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/666756096.webp?k=edc4bb1ac5b5212d5dc767e222e266b1e5e02882c41fabafc574f35f1ba5853a&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-regia.html',
                ],
                [
                    'name'         => 'Palette Hotel Pondokan Tjiburial',
                    'price'        => 228188,
                    'review_score' => 7.9,
                    'review_count' => 84,
                    'room_type'    => 'Superior Twin Room',
                    'location'     => 'Dago Pakar, Bandung',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/910929491.webp?k=478668576b2005f9f03e9227ac0fff9d4806b8f8f7d6c34980feb78446f3fac2&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/townhouse-oak-pondokan-tjiburial.html',
                ],
                [
                    'name'         => 'The Papandayan',
                    'price'        => 880000,
                    'review_score' => 8.6,
                    'review_count' => 1400,
                    'room_type'    => 'Classic King Room',
                    'location'     => 'Lengkong, Bandung',
                    'image'        => 'bandung.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-papandayan.html',
                ],
            ],
            'lombok' => [
                [
                    'name'         => 'Rumah Putih Edi',
                    'price'        => 145800,
                    'review_score' => 7.8,
                    'review_count' => 81,
                    'room_type'    => 'Double Room',
                    'location'     => 'Sengkol, Lombok Tengah',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/596485860.webp?k=57152e49d90807268f6a2b2736a47b10a5acd0ea648744dae1870d4ce0cd779f&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/rumah-putih-edi.html',
                ],
                [
                    'name'         => 'Penginapan Bangsal Baru',
                    'price'        => 202500,
                    'review_score' => 8.0,
                    'review_count' => 65,
                    'room_type'    => 'Double Room',
                    'location'     => 'Pemenang, Lombok Utara',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/890862356.webp?k=840ac824ff1b541b03afbbe5b6203f552e670101fa3b267812a6a9e91ab3cd9f&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/penginapan-bangsal-baru.html',
                ],
                [
                    'name'         => 'Sajang Valley Estate',
                    'price'        => 280000,
                    'review_score' => 9.5,
                    'review_count' => 21,
                    'room_type'    => 'Deluxe Double Room',
                    'location'     => 'Sajang, Sembalun, Lombok',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/711033477.webp?k=8cec745acb2c8f07306a536f47f8d8506e09d5a32c5f44773421a9f348df2b95&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/sajang-valley-estate.html',
                ],
                [
                    'name'         => 'Sammy Cottage Senggigi',
                    'price'        => 301320,
                    'review_score' => 9.1,
                    'review_count' => 466,
                    'room_type'    => 'Standard Double Room',
                    'location'     => 'Mangsit, Senggigi, Lombok',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/725601802.webp?k=25669a620244f8b5aebe3ae83f2a7cb213cc4db23fbd086b33a592c0d897ad9a&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/sammy-cottage-senggigi.html',
                ],
                [
                    'name'         => 'Holiday Resort Lombok',
                    'price'        => 793253,
                    'review_score' => 8.4,
                    'review_count' => 3026,
                    'room_type'    => 'Garden Chalet',
                    'location'     => 'Mangsit, Senggigi, Lombok',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/932488993.webp?k=567cf944794ec64fd0628388179baa428b5c030b6ae72a97038db3865beb69aa&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/holiday-resort-lombok.html',
                ],
                [
                    'name'         => 'Kanalla Boutique Hotel - Adults Only',
                    'price'        => 983238,
                    'review_score' => 9.2,
                    'review_count' => 147,
                    'room_type'    => 'King Room',
                    'location'     => 'Kuta Lombok',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/949884357.webp?k=bb0a60462f6d84523e9b8e0dfc19717a7123688f4fbef073fb64e96d791dcbbe&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/kanalla-boutique.html',
                ],
                [
                    'name'         => 'Katamaran Hotel & Resort Lombok',
                    'price'        => 1754408,
                    'review_score' => 9.2,
                    'review_count' => 1900,
                    'room_type'    => 'Premier Twin',
                    'location'     => 'Mangsit, Senggigi, Lombok',
                    'image_url'    => 'https://cf.bstatic.com/xdata/images/hotel/square240/822138813.webp?k=44cf8e5e9e26b1529c7dea36574ed8c7d7407e13f67d44849684ed15fb239b3a&o=',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/katamaran-resort.html',
                ],
            ],
            'bajo' => [
                [
                    'name'         => 'Back To Bajo Hostel',
                    'price'        => 250000,
                    'review_score' => 8.2,
                    'review_count' => 310,
                    'room_type'    => 'Private & Dorm Room',
                    'location'     => 'Labuan Bajo, Flores',
                    'image'        => 'labuan-bajo.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/back-to-bajo-hostel-labuan-bajo.en-gb.html',
                ],
                [
                    'name'         => 'La Boheme Bajo',
                    'price'        => 390000,
                    'review_score' => 8.4,
                    'review_count' => 540,
                    'room_type'    => 'Ocean Breeze Private Room',
                    'location'     => 'Labuan Bajo, Manggarai Barat',
                    'image'        => 'labuan-bajo.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/la-boheme-bajo-kabupaten-manggarai-barat.html',
                ],
                [
                    'name'         => 'Seaesta Komodo Hotel & Hostel',
                    'price'        => 620000,
                    'review_score' => 8.7,
                    'review_count' => 920,
                    'room_type'    => 'Private Queen Room',
                    'location'     => 'Soekarno Hatta, Labuan Bajo',
                    'image'        => 'labuan-bajo.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/seaesta-komodo.html',
                ],
                [
                    'name'         => 'Luwansa Beach Hotel',
                    'price'        => 1150000,
                    'review_score' => 8.5,
                    'review_count' => 610,
                    'room_type'    => 'Deluxe Garden View',
                    'location'     => 'Pantai Pede, Labuan Bajo',
                    'image'        => 'labuan-bajo.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/luwansa-beach.html',
                ],
                [
                    'name'         => 'AYANA Komodo Waecicu Beach',
                    'price'        => 3200000,
                    'review_score' => 9.5,
                    'review_count' => 780,
                    'room_type'    => 'Full Ocean View Room',
                    'location'     => 'Pantai Waecicu, Labuan Bajo',
                    'image'        => 'labuan-bajo.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/ayana-komodo-waecicu-beach.html',
                ],
                [
                    'name'         => 'Plataran Komodo Resort & Spa',
                    'price'        => 4100000,
                    'review_score' => 9.6,
                    'review_count' => 520,
                    'room_type'    => 'Deluxe Beachfront Villa',
                    'location'     => 'Waecicu, Labuan Bajo',
                    'image'        => 'labuan-bajo.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/plataran-komodo-resort-spa.html',
                ],
            ],
            'malang' => [
                [
                    'name'         => 'KalaKoala Hostel',
                    'price'        => 180000,
                    'review_score' => 8.9,
                    'review_count' => 340,
                    'room_type'    => 'Private Double Room',
                    'location'     => 'Blimbing, Malang',
                    'image'        => 'malang.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/kalakoala.id.html',
                ],
                [
                    'name'         => 'COZY Boutique Guest House',
                    'price'        => 310000,
                    'review_score' => 8.8,
                    'review_count' => 280,
                    'room_type'    => 'Deluxe Double Room with Balcony',
                    'location'     => 'Simpang Ijen, Malang',
                    'image'        => 'malang.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/cozy-guest-house.html',
                ],
                [
                    'name'         => 'Ijen Suites Resort & Convention',
                    'price'        => 680000,
                    'review_score' => 8.6,
                    'review_count' => 890,
                    'room_type'    => 'Superior Twin Room',
                    'location'     => 'Ijen Nirwana, Malang',
                    'image'        => 'malang.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/ijen-suites-resort-amp-convention.id.html',
                ],
                [
                    'name'         => 'The Alana Hotel & Convention Center Malang',
                    'price'        => 750000,
                    'review_score' => 8.7,
                    'review_count' => 720,
                    'room_type'    => 'Deluxe Room',
                    'location'     => 'Blimbing, Malang',
                    'image'        => 'malang.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-alana-malang.id.html',
                ],
                [
                    'name'         => 'Grand Mercure Malang Mirama',
                    'price'        => 1100000,
                    'review_score' => 9.1,
                    'review_count' => 940,
                    'room_type'    => 'Superior King Room',
                    'location'     => 'Blimbing, Malang',
                    'image'        => 'malang.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/grand-mercure-malang.html',
                ],
                [
                    'name'         => 'The Shalimar Boutique Hotel',
                    'price'        => 1350000,
                    'review_score' => 9.2,
                    'review_count' => 640,
                    'room_type'    => 'Deluxe Heritage Room',
                    'location'     => 'Klojen, Malang',
                    'image'        => 'malang.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/the-shalimar-boutique.html',
                ],
            ],
            'toba' => [
                [
                    'name'         => 'Sanggam Aek Sere',
                    'price'        => 250000,
                    'review_score' => 8.5,
                    'review_count' => 210,
                    'room_type'    => 'Lake View Standard Room',
                    'location'     => 'Danau Toba, Samosir',
                    'image'        => 'danau-toba.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/sanggam-beach-kabupaten-samosir.html',
                ],
                [
                    'name'         => 'Toledo Inn',
                    'price'        => 380000,
                    'review_score' => 8.2,
                    'review_count' => 450,
                    'room_type'    => 'Standard Lakefront Room',
                    'location'     => 'Tuktuk Siadong, Samosir',
                    'image'        => 'danau-toba.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/toledo-inn-kabupaten-samosir.html',
                ],
                [
                    'name'         => 'Tabo Cottages',
                    'price'        => 520000,
                    'review_score' => 8.8,
                    'review_count' => 620,
                    'room_type'    => 'Batak Style Cottage',
                    'location'     => 'Tuktuk Siadong, Pulau Samosir',
                    'image'        => 'danau-toba.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/tabo-cottages-kabupaten-samosir2.html',
                ],
                [
                    'name'         => 'Bobocabin Patra, Parapat',
                    'price'        => 690000,
                    'review_score' => 8.9,
                    'review_count' => 380,
                    'room_type'    => 'Deluxe Smart Cabin',
                    'location'     => 'Parapat, Danau Toba',
                    'image'        => 'danau-toba.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/bobocabin-patra-parapat.en-gb.html',
                ],
                [
                    'name'         => 'Marianna Resort And Convention Tuktuk',
                    'price'        => 1450000,
                    'review_score' => 9.1,
                    'review_count' => 530,
                    'room_type'    => 'Deluxe King Lake View',
                    'location'     => 'Tuktuk, Samosir',
                    'image'        => 'danau-toba.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/marianna-resort-amp-convention.nl.html',
                ],
            ],
            'raja ampat' => [
                [
                    'name'         => 'Nyande Raja Ampat',
                    'price'        => 650000,
                    'review_score' => 8.7,
                    'review_count' => 190,
                    'room_type'    => 'Beachfront Eco Room',
                    'location'     => 'Pulau Mansuar, Raja Ampat',
                    'image'        => 'raja-ampat.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/nyande-eco-guest-house.id.html',
                ],
                [
                    'name'         => 'Kombrof Homestay Raja Ampat & Dive Center',
                    'price'        => 750000,
                    'review_score' => 8.8,
                    'review_count' => 230,
                    'room_type'    => 'Sea View Bungalow',
                    'location'     => 'Waisai / Arborek, Raja Ampat',
                    'image'        => 'raja-ampat.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/kombrof-homestay-wasai.id.html',
                ],
                [
                    'name'         => 'Coriana Dive Resort',
                    'price'        => 1200000,
                    'review_score' => 8.6,
                    'review_count' => 145,
                    'room_type'    => 'Garden Cottage',
                    'location'     => 'Waisai, Raja Ampat',
                    'image'        => 'raja-ampat.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/coriana-dive-resort.id.html',
                ],
                [
                    'name'         => 'Raja Ampat Dive Lodge',
                    'price'        => 1950000,
                    'review_score' => 8.9,
                    'review_count' => 310,
                    'room_type'    => 'Superior Beach Bungalow',
                    'location'     => 'Pulau Mansuar, Raja Ampat',
                    'image'        => 'raja-ampat.jpg',
                    'hotel_url'    => 'https://www.booking.com/hotel/id/raja-ampat-dive-lodge.html',
                ],
            ],
        ];

        $matched = null;
        foreach ($presets as $k => $list) {
            if (
                str_contains($dLower, $k)
                || ($k === 'jogja' && str_contains($dLower, 'yogya'))
                || ($k === 'toba' && (str_contains($dLower, 'samosir') || str_contains($dLower, 'parapat')))
                || ($k === 'raja ampat' && (str_contains($dLower, 'waisai') || str_contains($dLower, 'mansuar')))
            ) {
                $matched = $list;
                break;
            }
        }

        // Strict Booking.com validity rule: never invent fictional hotels for unlisted destinations
        if (! $matched) {
            return [];
        }

        $hotels = [];
        foreach ($matched as $h) {
            $nightly = (int) ($h['price'] ?? 0);
            $imageUrl = ! empty($h['image_url'])
                ? (string) $h['image_url']
                : base_url('img/destinations/' . ($h['image'] ?? 'yogyakarta.jpg'));

            $hotels[] = [
                'name'         => $h['name'],
                'price_string' => 'Rp ' . number_format($nightly, 0, ',', '.') . ' / malam',
                'price'        => $nightly,
                'review_score' => $h['review_score'],
                'review_count' => $h['review_count'],
                'room_type'    => $h['room_type'],
                'location'     => $h['location'],
                'image_url'    => $imageUrl,
                'link'         => self::buildPropertyUrl($h['name'], $destination, $checkinDate, $checkoutDate, $adults, $h['hotel_url']),
                'is_live'      => false,
            ];
        }

        return array_slice($hotels, 0, $limit);
    }
}
