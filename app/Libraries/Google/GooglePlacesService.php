<?php

namespace App\Libraries\Google;

use Config\Services;

class GooglePlacesService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://places.googleapis.com/v1/places';

    public function __construct()
    {
        $this->apiKey = (string) (env('google.maps.apiKey') ?: getenv('google.maps.apiKey') ?: 'AIzaSyA7z3Ky7mgi8rGh10XNJ1pCzLiCuc-emZM');
    }

    /**
     * Search and retrieve real Google Maps place details including rating, user rating count, address, opening hours, and direct Google Maps URI.
     *
     * @param string $placeName e.g. "Candi Prambanan" or "Warung Nasi Uduk Saluyu"
     * @param string|null $destination e.g. "Yogyakarta" or "Lebak"
     * @return array|null
     */
    public function getPlaceDetails(string $placeName, ?string $destination = null): ?array
    {
        $placeName = trim($placeName);
        if (empty($placeName)) {
            return null;
        }

        // Clean query: strip common Indonesian activity prefixes if present
        $cleanName = preg_replace('/^(Sarapan|Makan Siang|Makan Malam|Kunjungan ke|Wisata ke|Jalan-jalan ke|Menikmati|Beli Oleh-oleh di|Santai di)\s+/iu', '', $placeName);
        $searchQuery = trim($cleanName . ' ' . ($destination ?? ''));

        // Cache for 7 days (604800 seconds) to conserve Google Cloud quota
        $cacheKey = 'gplaces_' . md5(strtolower($searchQuery));
        try {
            $cached = cache($cacheKey);
            if (! empty($cached) && is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {}

        if (empty($this->apiKey)) {
            return $this->buildFallback($cleanName, $destination);
        }

        try {
            $client = Services::curlrequest([
                'base_uri' => $this->baseUrl,
                'timeout'  => 8,
                'headers'  => [
                    'Content-Type'     => 'application/json',
                    'X-Goog-Api-Key'   => $this->apiKey,
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.rating,places.userRatingCount,places.googleMapsUri,places.currentOpeningHours,places.primaryTypeDisplayName',
                ],
            ]);

            $response = $client->post('https://places.googleapis.com/v1/places:searchText', [
                'json' => [
                    'textQuery'    => $searchQuery,
                    'languageCode' => 'id',
                ],
                'http_errors' => false,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode === 200) {
                $body = json_decode($response->getBody(), true);
                $place = $body['places'][0] ?? null;

                if (! empty($place)) {
                    $result = [
                        'id'                => (string) ($place['id'] ?? ''),
                        'name'              => (string) ($place['displayName']['text'] ?? $cleanName),
                        'rating'            => isset($place['rating']) ? (float) $place['rating'] : null,
                        'user_rating_count' => isset($place['userRatingCount']) ? (int) $place['userRatingCount'] : null,
                        'address'           => (string) ($place['formattedAddress'] ?? ''),
                        'google_maps_url'   => (string) ($place['googleMapsUri'] ?? ('https://www.google.com/maps/search/?api=1&query=' . urlencode($searchQuery))),
                        'is_open'           => isset($place['currentOpeningHours']['openNow']) ? (bool) $place['currentOpeningHours']['openNow'] : null,
                        'category'          => (string) ($place['primaryTypeDisplayName']['text'] ?? ''),
                        'is_verified'       => true,
                    ];

                    try {
                        cache()->save($cacheKey, $result, 604800); // 7 days
                    } catch (\Throwable $ce) {}

                    return $result;
                }
            } else {
                log_message('warning', "GooglePlacesService returned status {$statusCode}: " . substr($response->getBody(), 0, 200));
            }
        } catch (\Throwable $e) {
            log_message('error', 'GooglePlacesService Exception: ' . $e->getMessage());
        }

        return $this->buildFallback($cleanName, $destination);
    }

    /**
     * Enrich an itinerary array by fetching Google Place details for each activity.
     */
    public function enrichItinerary(array $itinerary, ?string $destination = null): array
    {
        $enriched = [];
        foreach ($itinerary as $item) {
            $locationOrTitle = ! empty($item['location']) ? $item['location'] : ($item['title'] ?? $item['activity'] ?? '');
            $place = $this->getPlaceDetails($locationOrTitle, $destination);
            $item['google_place'] = $place;
            $cat = (string) ($item['category'] ?? '');
            $item['place_type'] = self::determinePlaceType($locationOrTitle, $cat, $place['category'] ?? '');
            $enriched[] = $item;
        }

        return $enriched;
    }

    /**
     * Search live verified Google Maps places (Wisata, Hotel, Kuliner, dll).
     */
    public function searchPlaces(string $query, int $limit = 6): array
    {
        $query = trim($query);
        if (empty($query)) {
            return [];
        }

        $cacheKey = 'gplaces_search_' . md5(strtolower($query . '_' . $limit));
        try {
            $cached = cache($cacheKey);
            if (! empty($cached) && is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {}

        if (empty($this->apiKey)) {
            return [];
        }

        try {
            $client = Services::curlrequest([
                'base_uri' => $this->baseUrl,
                'timeout'  => 8,
                'headers'  => [
                    'Content-Type'     => 'application/json',
                    'X-Goog-Api-Key'   => $this->apiKey,
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.rating,places.userRatingCount,places.googleMapsUri,places.currentOpeningHours,places.primaryTypeDisplayName,places.types',
                ],
            ]);

            $response = $client->post('https://places.googleapis.com/v1/places:searchText', [
                'json' => [
                    'textQuery'    => $query,
                    'languageCode' => 'id',
                    'pageSize'     => min(20, max(1, $limit)),
                ],
                'http_errors' => false,
            ]);

            if ($response->getStatusCode() === 200) {
                $body = json_decode($response->getBody(), true);
                $rawPlaces = $body['places'] ?? [];
                $results = [];

                foreach ($rawPlaces as $p) {
                    $name = (string) ($p['displayName']['text'] ?? '');
                    $cat = (string) ($p['primaryTypeDisplayName']['text'] ?? '');
                    $type = self::determinePlaceType($name, $cat, implode(' ', $p['types'] ?? []));

                    $results[] = [
                        'id'                => (string) ($p['id'] ?? ''),
                        'name'              => $name,
                        'rating'            => isset($p['rating']) ? (float) $p['rating'] : null,
                        'user_rating_count' => isset($p['userRatingCount']) ? (int) $p['userRatingCount'] : null,
                        'address'           => (string) ($p['formattedAddress'] ?? ''),
                        'google_maps_url'   => (string) ($p['googleMapsUri'] ?? ('https://www.google.com/maps/search/?api=1&query=' . urlencode($name))),
                        'is_open'           => isset($p['currentOpeningHours']['openNow']) ? (bool) $p['currentOpeningHours']['openNow'] : null,
                        'category'          => $cat ?: 'Tempat Menarik',
                        'place_type'        => $type,
                        'is_verified'       => true,
                    ];
                }

                try {
                    cache()->save($cacheKey, $results, 604800); // 7 days
                } catch (\Throwable $ce) {}

                return $results;
            }
        } catch (\Throwable $e) {
            log_message('error', 'GooglePlacesService searchPlaces Exception: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Enrich a single destination with live verified Google Maps data and place type.
     */
    public function enrichDestination(array $dest): array
    {
        $searchTarget = !empty($dest['object']) ? explode('&', $dest['object'])[0] : $dest['name'];
        $place = $this->getPlaceDetails(trim($searchTarget), $dest['name']);
        $dest['google_place'] = $place;
        $dest['place_type'] = self::determinePlaceType($dest['name'], $dest['category'] ?? '');
        return $dest;
    }

    /**
     * Helper to classify a place into its natural type:
     * - 'wisata': Objek Wisata, Candi, Pantai, Alam, Museum
     * - 'hotel': Hotel, Resort, Villa, Penginapan, Homestay
     * - 'kuliner': Kuliner, Restoran, Kafe, Warung, Makanan Khas
     * - 'kota': Kota, Kabupaten, Kawasan Destinasi
     */
    public static function determinePlaceType(string $name, string $category = '', ?string $extra = null): string
    {
        $text = strtolower($name . ' ' . $category . ' ' . ($extra ?? ''));

        // Hotel & Penginapan
        if (preg_match('/\b(hotel|resort|villa|penginapan|homestay|hostel|inn|cottage|guest house|suite|glamping|lodge|lodging|bed and breakfast)\b/iu', $text)) {
            return 'hotel';
        }

        // Kuliner & Restoran
        if (preg_match('/\b(restoran|restaurant|rumah makan|warung|cafe|kafe|kuliner|coffee|kopi|bakso|soto|gudeg|bebek|ayam|nasi|seafood|bakery|dapur|makan|food)\b/iu', $text)) {
            return 'kuliner';
        }

        // Kota & Kawasan Daerah
        if (preg_match('/\b(kota|kabupaten|provinsi|wilayah|daerah istimewa|regency|city|kepulauan|pulau dewata)\b/iu', $text) && !preg_match('/\b(taman|pantai|candi|wisata)\b/iu', $text)) {
            return 'kota';
        }

        // Default to Wisata
        return 'wisata';
    }

    /**
     * Fallback structure when Google API is offline or returns nothing.
     */
    protected function buildFallback(string $cleanName, ?string $destination): array
    {
        $query = trim($cleanName . ' ' . ($destination ?? ''));
        return [
            'id'                => '',
            'name'              => $cleanName,
            'rating'            => null,
            'user_rating_count' => null,
            'address'           => '',
            'google_maps_url'   => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($query),
            'is_open'           => null,
            'category'          => '',
            'is_verified'       => false,
        ];
    }
}
