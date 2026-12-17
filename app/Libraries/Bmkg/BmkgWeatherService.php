<?php

namespace App\Libraries\Bmkg;

class BmkgWeatherService
{
    /**
     * Map of tourist destinations to BMKG adm4 codes (Mendagri level IV).
     */
    protected array $destinationAdm4Map = [
        'jakarta'       => '31.71.03.1001', // Kemayoran, Jakarta Pusat
        'depok'         => '32.76.01.1001', // Pancoran Mas, Kota Depok
        'sawangan'      => '32.76.04.1001', // Sawangan, Kota Depok
        'bogor'         => '32.71.01.1001', // Bogor Tengah, Kota Bogor
        'puncak'        => '32.01.25.2001', // Cisarua Puncak, Kab. Bogor
        'bekasi'        => '32.75.01.1001', // Bekasi Timur, Kota Bekasi
        'tangerang'     => '36.71.01.1001', // Kota Tangerang
        'tangsel'       => '36.74.01.1001', // Kota Tangerang Selatan
        'serpong'       => '36.74.03.1001', // Serpong / BSD
        'bsd'           => '36.74.03.1001',
        'cirebon'       => '32.74.01.1001',
        'sukabumi'      => '32.72.01.1001',
        'bali'          => '51.71.01.1001', // Denpasar Selatan, Bali
        'denpasar'      => '51.71.01.1001',
        'kuta'          => '51.03.01.1001', // Kuta, Badung
        'ubud'          => '51.04.03.2001', // Ubud, Gianyar
        'yogyakarta'    => '34.71.01.1001', // Kraton, Kota Yogyakarta
        'jogja'         => '34.71.01.1001',
        'sleman'        => '34.04.01.2001',
        'bantul'        => '34.02.01.2001',
        'labuan bajo'   => '53.15.01.1001', // Komodo, Manggarai Barat, NTT
        'komodo'        => '53.15.01.1001',
        'bandung'       => '32.73.01.1001', // Sukasari, Kota Bandung
        'lembang'       => '32.17.01.2001',
        'malang'        => '35.73.01.1001', // Klojen, Kota Malang
        'bromo'         => '35.13.01.2001', // Sukapura, Probolinggo (Bromo)
        'batu'          => '35.79.01.1001', // Batu
        'lombok'        => '52.71.01.1001', // Mataram, NTB
        'gili'          => '52.01.01.2001', // Lombok Barat / Utara
        'danau toba'    => '12.17.01.2001', // Simanindo, Samosir, Sumut
        'samosir'       => '12.17.01.2001',
        'medan'         => '12.71.01.1001',
        'raja ampat'    => '92.05.01.2001', // Kota Waisai, Raja Ampat, Papua Barat Daya
        'surabaya'      => '35.78.01.1001',
        'semarang'      => '33.74.01.1001',
        'solo'          => '33.72.01.1001',
        'surakarta'     => '33.72.01.1001',
        'banyuwangi'    => '35.10.01.1001',
        'dieng'         => '33.07.01.2001', // Kejajar, Wonosobo
        'padang'        => '13.71.01.1001',
        'bukittinggi'   => '13.75.01.1001',
        'banda aceh'    => '11.71.01.1001',
        'sabang'        => '11.72.01.1001',
        'belitung'      => '19.02.01.1001', // Tanjung Pandan
        'batam'         => '21.71.01.1001',
        'palembang'     => '16.71.01.1001',
        'derawan'       => '64.03.01.2001', // Berau, Kaltim
        'balikpapan'    => '64.71.01.1001',
        'banjarmasin'   => '63.71.01.1001',
        'pontianak'     => '61.71.01.1001',
        'makassar'      => '73.71.01.1001',
        'toraja'        => '73.18.01.1001', // Makale, Tana Toraja
        'manado'        => '71.71.01.1001',
        'bunaken'       => '71.71.01.1001',
        'wakatobi'      => '74.07.01.1001',
        'banda neira'   => '81.01.01.2001', // Banda, Maluku Tengah
        'ambon'         => '81.71.01.1001',
        'jayapura'      => '91.71.01.1001',
        'sumba'         => '53.12.01.1001',
    ];

    /**
     * Get forecast for a destination.
     *
     * @param string      $destination Destination name
     * @param int         $days        Number of trip days to forecast (1 to 7)
     * @param string|null $startDate   Trip departure date (Y-m-d) to align day dates
     * @return array
     */
    public function getForecast(string $destination, int $days = 3, ?string $startDate = null): array
    {
        $adm4 = $this->resolveAdm4($destination);
        $cacheKey = 'bmkg_weather_' . $adm4;
        $cached = cache($cacheKey);

        if ($cached !== null && is_array($cached)) {
            return $this->formatDays($cached, $days, $destination, $startDate);
        }

        $rawData = $this->fetchFromBmkg($adm4);

        if ($rawData !== null) {
            cache()->save($cacheKey, $rawData, 3600 * 2); // Cache for 2 hours
            return $this->formatDays($rawData, $days, $destination, $startDate);
        }

        // Return fallback simulation based on destination if network is down
        return $this->getFallbackForecast($destination, $days, $startDate);
    }

    /**
     * Resolve adm4 code from destination string.
     */
    public function resolveAdm4(string $destination): string
    {
        $lower = strtolower(trim($destination));

        foreach ($this->destinationAdm4Map as $key => $code) {
            if (strpos($lower, $key) !== false || strpos($key, $lower) !== false) {
                return $code;
            }
        }

        // Regional fallbacks
        if (preg_match('/(jawa barat|tasik|garut|cianjur|subang)/i', $lower)) {
            return '32.73.01.1001';
        }
        if (preg_match('/(banten|lebak|pandeglang|cilegon)/i', $lower)) {
            return '36.71.01.1001';
        }
        if (preg_match('/(jawa timur|kediri|jember|madiun)/i', $lower)) {
            return '35.73.01.1001';
        }
        if (preg_match('/(jawa tengah|kudus|magelang|pekalongan)/i', $lower)) {
            return '33.74.01.1001';
        }
        if (preg_match('/(sumatera|riau|jambi|bengkulu|lampung)/i', $lower)) {
            return '13.71.01.1001';
        }
        if (preg_match('/(papua|merauke|biak|timika)/i', $lower)) {
            return '91.71.01.1001';
        }
        if (preg_match('/(sulawesi|palu|kendari|gorontalo)/i', $lower)) {
            return '73.71.01.1001';
        }
        if (preg_match('/(kalimantan|samarinda|tarakan)/i', $lower)) {
            return '64.71.01.1001';
        }

        // Default to Jakarta
        return '31.71.03.1001';
    }

    /**
     * Fetch from BMKG official API with timeout.
     */
    protected function fetchFromBmkg(string $adm4): ?array
    {
        $url = "https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4=" . urlencode($adm4);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_USERAGENT      => 'KELANA-Travel-Planner/1.0',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($response)) {
            $json = json_decode($response, true);
            if (!empty($json['data'][0]['cuaca'])) {
                return $json;
            }
        }

        return null;
    }

    /**
     * Format BMKG raw multi-hour data into clean day-by-day traveler forecast.
     */
    protected function formatDays(array $bmkgJson, int $days, string $destination = '', ?string $startDate = null): array
    {
        $cuacaGroups = $bmkgJson['data'][0]['cuaca'] ?? [];
        $lokasi = $bmkgJson['lokasi'] ?? [];
        $kotkab = $lokasi['kotkab'] ?? '';
        $provinsi = $lokasi['provinsi'] ?? 'Indonesia';
        
        if (! empty($destination)) {
            $lokasiStr = $destination . ' (' . (!empty($kotkab) ? $kotkab . ', ' : '') . $provinsi . ')';
        } else {
            $lokasiStr = ($lokasi['desa'] ?? '') . ', ' . $kotkab . ' (' . $provinsi . ')';
        }

        $formattedDays = [];
        $dayIndex = 1;

        foreach ($cuacaGroups as $group) {
            if ($dayIndex > $days) break;

            // Pick midday item (approx 12:00 or 15:00) for primary daytime representation
            $midItem = null;
            $temps = [];
            $rainChance = false;

            foreach ($group as $slot) {
                if (isset($slot['t'])) {
                    $temps[] = (int) $slot['t'];
                }
                $desc = strtolower($slot['weather_desc'] ?? '');
                if (strpos($desc, 'hujan') !== false || strpos($desc, 'petir') !== false) {
                    $rainChance = true;
                }
                $hour = (int) date('H', strtotime($slot['local_datetime'] ?? '12:00:00'));
                if ($hour >= 11 && $hour <= 15 && $midItem === null) {
                    $midItem = $slot;
                }
            }

            if ($midItem === null && !empty($group[0])) {
                $midItem = $group[0];
            }

            $minT = !empty($temps) ? min($temps) : 24;
            $maxT = !empty($temps) ? max($temps) : 31;
            $desc = $midItem['weather_desc'] ?? 'Cerah Berawan';
            $icon = $midItem['image'] ?? 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah%20berawan-am.svg';

            $advice = 'Cuaca cerah bersahabat. Cocok untuk semua aktivitas luar ruangan.';
            if (strpos(strtolower($desc), 'hujan lebat') !== false || strpos(strtolower($desc), 'petir') !== false) {
                $advice = 'Waspada potensi hujan lebat/petir. Siapkan rencana cadangan indoor.';
            } elseif (strpos(strtolower($desc), 'hujan') !== false || $rainChance) {
                $advice = 'Potensi hujan ringan di beberapa waktu. Bawa payung lipat atau jas hujan.';
            } elseif (strpos(strtolower($desc), 'berawan') !== false) {
                $advice = 'Langit teduh berawan. Sangat nyaman untuk jalan santai dan fotografi.';
            } elseif (strpos(strtolower($desc), 'cerah') !== false) {
                $advice = 'Matahari cukup terik. Gunakan tabir surya SPF 50 dan bawa air mineral.';
            }

            $dayDate = !empty($startDate) 
                ? date('d M Y', strtotime($startDate . " + " . ($dayIndex - 1) . " days"))
                : (!empty($midItem['local_datetime']) ? date('d M Y', strtotime($midItem['local_datetime'])) : "Hari ke-{$dayIndex}");

            $formattedDays[] = [
                'day'          => $dayIndex,
                'date'         => $dayDate,
                'temp_min'     => $minT,
                'temp_max'     => $maxT,
                'temp_avg'     => round(($minT + $maxT) / 2),
                'condition'    => $desc,
                'icon_url'     => $icon,
                'humidity'     => $midItem['hu'] ?? 75,
                'wind_speed'   => $midItem['ws'] ?? 10,
                'rain_warning' => $rainChance,
                'advice'       => $advice,
            ];

            $dayIndex++;
        }

        // If fewer days returned by BMKG API than trip duration, repeat sensible forecast
        while ($dayIndex <= $days) {
            $last = !empty($formattedDays) ? end($formattedDays) : null;
            $dayDate = !empty($startDate)
                ? date('d M Y', strtotime($startDate . " + " . ($dayIndex - 1) . " days"))
                : "Hari ke-{$dayIndex}";

            $formattedDays[] = [
                'day'          => $dayIndex,
                'date'         => $dayDate,
                'temp_min'     => $last['temp_min'] ?? 24,
                'temp_max'     => $last['temp_max'] ?? 31,
                'temp_avg'     => $last['temp_avg'] ?? 28,
                'condition'    => $last['condition'] ?? 'Cerah Berawan',
                'icon_url'     => $last['icon_url'] ?? 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah%20berawan-am.svg',
                'humidity'     => $last['humidity'] ?? 75,
                'wind_speed'   => $last['wind_speed'] ?? 10,
                'rain_warning' => $last['rain_warning'] ?? false,
                'advice'       => $last['advice'] ?? 'Cuaca umumnya bersahabat. Siapkan perlengkapan dasar liburan.',
            ];
            $dayIndex++;
        }

        $leadDays = ! empty($startDate) ? (int) round((strtotime($startDate) - strtotime(date('Y-m-d'))) / 86400) : 0;
        $isLongRange = $leadDays > 3;

        return [
            'status'        => 'success',
            'source'        => 'BMKG (Badan Meteorologi, Klimatologi, dan Geofisika)',
            'location'      => $lokasiStr,
            'is_fallback'   => false,
            'lead_days'     => $leadDays,
            'is_long_range' => $isLongRange,
            'accuracy_note' => $isLongRange
                ? "Keberangkatan Anda {$leadDays} hari lagi. BMKG resmi hanya memprakirakan cuaca hingga H+3 dari hari ini, sehingga data di bawah menampilkan kondisi cuaca terkini sebagai gambaran awal."
                : null,
            'days'          => $formattedDays,
        ];
    }

    /**
     * Fallback forecast when offline or BMKG network unreachable.
     */
    protected function getFallbackForecast(string $destination, int $days, ?string $startDate = null): array
    {
        $formattedDays = [];
        $conditions = [
            ['desc' => 'Cerah Berawan', 'min' => 24, 'max' => 31, 'rain' => false, 'icon' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah%20berawan-am.svg', 'advice' => 'Cuaca cerah teduh, nyaman untuk eksplorasi pantai dan budaya.'],
            ['desc' => 'Cerah', 'min' => 25, 'max' => 32, 'rain' => false, 'icon' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah-am.svg', 'advice' => 'Matahari bersinar terik, kenakan kacamata hitam dan tabir surya.'],
            ['desc' => 'Berawan', 'min' => 23, 'max' => 30, 'rain' => false, 'icon' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/berawan-am.svg', 'advice' => 'Udara sejuk berangin, sangat ideal untuk aktivitas fotografi luar ruangan.'],
            ['desc' => 'Hujan Ringan', 'min' => 23, 'max' => 28, 'rain' => true, 'icon' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/hujan%20ringan-am.svg', 'advice' => 'Potensi hujan ringan di sore hari. Siapkan payung lipat atau jas hujan.'],
        ];

        for ($i = 1; $i <= $days; $i++) {
            $c = $conditions[($i - 1) % count($conditions)];
            $dayDate = !empty($startDate)
                ? date('d M Y', strtotime($startDate . " + " . ($i - 1) . " days"))
                : date('d M Y', strtotime("+".($i-1)." days"));

            $formattedDays[] = [
                'day'          => $i,
                'date'         => $dayDate,
                'temp_min'     => $c['min'],
                'temp_max'     => $c['max'],
                'temp_avg'     => round(($c['min'] + $c['max']) / 2),
                'condition'    => $c['desc'],
                'icon_url'     => $c['icon'],
                'humidity'     => 78,
                'wind_speed'   => 12,
                'rain_warning' => $c['rain'],
                'advice'       => $c['advice'],
            ];
        }

        $leadDays = ! empty($startDate) ? (int) round((strtotime($startDate) - strtotime(date('Y-m-d'))) / 86400) : 0;
        $isLongRange = $leadDays > 3;

        return [
            'status'        => 'success',
            'source'        => 'BMKG (Badan Meteorologi, Klimatologi, dan Geofisika)',
            'location'      => $destination . ', Indonesia',
            'is_fallback'   => true,
            'lead_days'     => $leadDays,
            'is_long_range' => $isLongRange,
            'accuracy_note' => $isLongRange
                ? "Keberangkatan Anda {$leadDays} hari lagi. BMKG resmi hanya memprakirakan cuaca hingga H+3 dari hari ini, sehingga data di bawah menampilkan pola cuaca terkini sebagai gambaran awal."
                : null,
            'days'          => $formattedDays,
        ];
    }
}
