<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Destinations extends BaseConfig
{
    /**
     * Featured 8 destinations metadata and local photo paths.
     */
    public array $list = [
        'Yogyakarta' => [
            'name'        => 'Yogyakarta',
            'object'      => 'Tugu Yogyakarta',
            'photo'       => '/img/destinations/yogyakarta.jpg',
            'tagline'     => 'Budaya, kraton, dan kuliner legendaris',
            'credit'      => 'Kelana Visuals',
        ],
        'Bali' => [
            'name'        => 'Bali',
            'object'      => 'Pura Ulun Danu Beratan',
            'photo'       => '/img/destinations/bali.jpg',
            'tagline'     => 'Pantai tropis, pura magis, dan senja',
            'credit'      => 'Kelana Visuals',
        ],
        'Labuan Bajo' => [
            'name'        => 'Labuan Bajo',
            'object'      => 'Pulau Padar',
            'photo'       => '/img/destinations/labuan-bajo.jpg',
            'tagline'     => 'Taman Nasional Komodo dan kepulauan eksotis',
            'credit'      => 'Kelana Visuals',
        ],
        'Bandung' => [
            'name'        => 'Bandung',
            'object'      => 'Kawah Putih',
            'photo'       => '/img/destinations/bandung.jpg',
            'tagline'     => 'Udara sejuk kawah belerang dan kafe estetik',
            'credit'      => 'Maneesh Shahani / Unsplash',
        ],
        'Malang' => [
            'name'        => 'Malang',
            'object'      => 'Alun-alun Tugu & Bromo',
            'photo'       => '/img/destinations/malang.jpg',
            'tagline'     => 'Lautan pasir Bromo, apel segar, dan arsitektur kolonial',
            'credit'      => 'Kelana Visuals',
        ],
        'Lombok' => [
            'name'        => 'Lombok',
            'object'      => 'Segara Anak, Rinjani',
            'photo'       => '/img/destinations/lombok.jpg',
            'tagline'     => 'Danau kawah megah, pantai perawan, dan Gili',
            'credit'      => 'Kelana Visuals',
        ],
        'Danau Toba' => [
            'name'        => 'Danau Toba',
            'object'      => 'Danau Toba & Samosir',
            'photo'       => '/img/destinations/danau-toba.jpg',
            'tagline'     => 'Danau vulkanik raksasa dan warisan Batak',
            'credit'      => 'Kelana Visuals',
        ],
        'Raja Ampat' => [
            'name'        => 'Raja Ampat',
            'object'      => 'Kepulauan Wayag',
            'photo'       => '/img/destinations/raja-ampat.jpg',
            'tagline'     => 'Surga bawah laut terkaya di planet bumi',
            'credit'      => 'Kelana Visuals',
        ],
    ];

    /**
     * Regional groupings of destinations across all parts of Indonesia.
     */
    public array $regions = [
        'Jawa' => [
            'name'  => 'Jawa',
            'desc'  => 'Pusat budaya, sejarah, kuliner, dan bentang vulkanik',
            'items' => [
                'Yogyakarta' => [
                    'name'    => 'Yogyakarta',
                    'object'  => 'Tugu & Candi Prambanan',
                    'photo'   => '/img/destinations/yogyakarta.jpg',
                    'tagline' => 'Budaya kraton, gudeg, dan seni kontemporer',
                    'region'  => 'Jawa',
                ],
                'Bandung' => [
                    'name'    => 'Bandung',
                    'object'  => 'Kawah Putih & Lembang',
                    'photo'   => '/img/destinations/bandung.jpg',
                    'tagline' => 'Udara sejuk kawah belerang dan kafe estetik',
                    'region'  => 'Jawa',
                ],
                'Malang' => [
                    'name'    => 'Malang & Bromo',
                    'object'  => 'Lautan Pasir Gunung Bromo',
                    'photo'   => '/img/destinations/malang.jpg',
                    'tagline' => 'Sunrise Bromo, apel segar, dan kota sejuk',
                    'region'  => 'Jawa',
                ],
                'Banyuwangi' => [
                    'name'    => 'Banyuwangi',
                    'object'  => 'Blue Fire Ijen & Baluran',
                    'photo'   => '/img/destinations/malang.jpg',
                    'tagline' => 'Api biru kawah Ijen dan savana ala Afrika',
                    'region'  => 'Jawa',
                ],
                'Solo' => [
                    'name'    => 'Solo (Surakarta)',
                    'object'  => 'Keraton & Pasar Klewer',
                    'photo'   => '/img/destinations/yogyakarta.jpg',
                    'tagline' => 'Pusat batik tradisi, kuliner liwet, dan ketenangan',
                    'region'  => 'Jawa',
                ],
                'Semarang' => [
                    'name'    => 'Semarang',
                    'object'  => 'Lawang Sewu & Kota Lama',
                    'photo'   => '/img/destinations/bandung.jpg',
                    'tagline' => 'Arsitektur kolonial, lumpia legendaris, dan pesona pesisir',
                    'region'  => 'Jawa',
                ],
                'Surabaya' => [
                    'name'    => 'Surabaya',
                    'object'  => 'Jembatan Suramadu & Tugu Pahlawan',
                    'photo'   => '/img/destinations/malang.jpg',
                    'tagline' => 'Metropolis maritim dan wisata sejarah kepahlawanan',
                    'region'  => 'Jawa',
                ],
                'Dieng' => [
                    'name'    => 'Dataran Tinggi Dieng',
                    'object'  => 'Kawah Sikidang & Telaga Warna',
                    'photo'   => '/img/destinations/bandung.jpg',
                    'tagline' => 'Negeri di atas awan berselimut kabut mistis',
                    'region'  => 'Jawa',
                ],
            ],
        ],
        'Bali & Nusa Tenggara' => [
            'name'  => 'Bali & Nusa Tenggara',
            'desc'  => 'Surga bahari tropis, teras sawah, dan pulau karang',
            'items' => [
                'Bali' => [
                    'name'    => 'Bali',
                    'object'  => 'Pura Ulun Danu & Ubud',
                    'photo'   => '/img/destinations/bali.jpg',
                    'tagline' => 'Pantai tropis, pura magis, dan senja memukau',
                    'region'  => 'Bali & Nusa Tenggara',
                ],
                'Labuan Bajo' => [
                    'name'    => 'Labuan Bajo & Komodo',
                    'object'  => 'Pulau Padar & TN Komodo',
                    'photo'   => '/img/destinations/labuan-bajo.jpg',
                    'tagline' => 'Habitat naga purba Komodo dan bukit savana',
                    'region'  => 'Bali & Nusa Tenggara',
                ],
                'Lombok' => [
                    'name'    => 'Lombok & Gili',
                    'object'  => 'Gunung Rinjani & Mandalika',
                    'photo'   => '/img/destinations/lombok.jpg',
                    'tagline' => 'Puncak Rinjani, pantai perawan, dan suasana damai Gili',
                    'region'  => 'Bali & Nusa Tenggara',
                ],
                'Sumba' => [
                    'name'    => 'Sumba',
                    'object'  => 'Pantai Mandorak & Kampung Adat Ratenggaro',
                    'photo'   => '/img/destinations/labuan-bajo.jpg',
                    'tagline' => 'Kuda sandelwood liar, pantai tersembunyi, dan megalitikum',
                    'region'  => 'Bali & Nusa Tenggara',
                ],
                'Alor' => [
                    'name'    => 'Kepulauan Alor',
                    'object'  => 'Selat Pantar & Desa Takpala',
                    'photo'   => '/img/destinations/bali.jpg',
                    'tagline' => 'Titik selam kelas dunia dan tradisi tenun ikat',
                    'region'  => 'Bali & Nusa Tenggara',
                ],
            ],
        ],
        'Sumatera' => [
            'name'  => 'Sumatera',
            'desc'  => 'Danau vulkanik raksasa, pulau tropis, dan warisan budaya',
            'items' => [
                'Danau Toba' => [
                    'name'    => 'Danau Toba & Samosir',
                    'object'  => 'Kaldera Danau Toba & Parapat',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Danau vulkanik terbesar dan kekayaan budaya Batak',
                    'region'  => 'Sumatera',
                ],
                'Padang' => [
                    'name'    => 'Padang & Bukittinggi',
                    'object'  => 'Ngarai Sianok & Jam Gadang',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Lembah ngarai megah, rumah gadang, dan kuliner terlezat',
                    'region'  => 'Sumatera',
                ],
                'Belitung' => [
                    'name'    => 'Belitung',
                    'object'  => 'Pantai Tanjung Tinggi & Batu Granit',
                    'photo'   => '/img/destinations/bali.jpg',
                    'tagline' => 'Batuan granit raksasa, pasir putih halus, dan air toska',
                    'region'  => 'Sumatera',
                ],
                'Banda Aceh' => [
                    'name'    => 'Banda Aceh & Sabang',
                    'object'  => 'Masjid Raya Baiturrahman & Titik Nol Weh',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Ujung barat nusantara, sejarah bahari, dan kopi gayo',
                    'region'  => 'Sumatera',
                ],
                'Batam' => [
                    'name'    => 'Batam & Bintan',
                    'object'  => 'Jembatan Barelang & Lagoi Bay',
                    'photo'   => '/img/destinations/bali.jpg',
                    'tagline' => 'Resor tepi laut bertaraf internasional dan wisata belanja',
                    'region'  => 'Sumatera',
                ],
                'Palembang' => [
                    'name'    => 'Palembang',
                    'object'  => 'Jembatan Ampera & Sungai Musi',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Kota tertua Sriwijaya dan surganya pempek asli',
                    'region'  => 'Sumatera',
                ],
            ],
        ],
        'Kalimantan' => [
            'name'  => 'Kalimantan',
            'desc'  => 'Hutan tropis tertua dunia, sungai megah, dan kepulauan atol',
            'items' => [
                'Derawan' => [
                    'name'    => 'Kepulauan Derawan & Maratua',
                    'object'  => 'Danau Ubur-ubur Kakaban & Labuan Cermin',
                    'photo'   => '/img/destinations/raja-ampat.jpg',
                    'tagline' => 'Danau ubur-ubur tanpa sengat dan penyu hijau raksasa',
                    'region'  => 'Kalimantan',
                ],
                'Balikpapan' => [
                    'name'    => 'Balikpapan & IKN Nusantara',
                    'object'  => 'Pantai Melawai & Titik Nol Nusantara',
                    'photo'   => '/img/destinations/bandung.jpg',
                    'tagline' => 'Gerbang ibu kota baru dengan pesona pesisir timur',
                    'region'  => 'Kalimantan',
                ],
                'Banjarmasin' => [
                    'name'    => 'Banjarmasin',
                    'object'  => 'Pasar Terapung Lok Baintan',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Kota seribu sungai dan tradisi niaga perahu jukung',
                    'region'  => 'Kalimantan',
                ],
                'Pontianak' => [
                    'name'    => 'Pontianak',
                    'object'  => 'Tugu Khatulistiwa & Sungai Kapuas',
                    'photo'   => '/img/destinations/bandung.jpg',
                    'tagline' => 'Titik nol ekuator bumi dan petualangan Sungai Kapuas',
                    'region'  => 'Kalimantan',
                ],
                'Tanjung Puting' => [
                    'name'    => 'Taman Nasional Tanjung Puting',
                    'object'  => 'Camp Leakey & Hutan Hujan Sekonyer',
                    'photo'   => '/img/destinations/labuan-bajo.jpg',
                    'tagline' => 'Safari perahu klotok dan habitat alami orangutan',
                    'region'  => 'Kalimantan',
                ],
            ],
        ],
        'Sulawesi' => [
            'name'  => 'Sulawesi',
            'desc'  => 'Ritual adat mistis, kars purba, dan taman laut dunia',
            'items' => [
                'Makassar' => [
                    'name'    => 'Makassar & Tana Toraja',
                    'object'  => 'Benteng Rotterdam & Kete Kesu',
                    'photo'   => '/img/destinations/labuan-bajo.jpg',
                    'tagline' => 'Rumah tongkonan megah, tebing kubur batu, dan coto legendaris',
                    'region'  => 'Sulawesi',
                ],
                'Manado' => [
                    'name'    => 'Manado & Bunaken',
                    'object'  => 'Taman Nasional Bunaken',
                    'photo'   => '/img/destinations/raja-ampat.jpg',
                    'tagline' => 'Dinding terumbu karang vertikal dan kuliner rica-rica',
                    'region'  => 'Sulawesi',
                ],
                'Wakatobi' => [
                    'name'    => 'Kepulauan Wakatobi',
                    'object'  => 'Taman Bawah Laut Wangi-Wangi',
                    'photo'   => '/img/destinations/bali.jpg',
                    'tagline' => 'Gugusan terumbu karang penghalang terindah di dunia',
                    'region'  => 'Sulawesi',
                ],
                'Likupang' => [
                    'name'    => 'Likupang',
                    'object'  => 'Pantai Pulisan & Bukit Larata',
                    'photo'   => '/img/destinations/lombok.jpg',
                    'tagline' => 'Destinasi super prioritas baru dengan pantai pasir putih',
                    'region'  => 'Sulawesi',
                ],
                'Gorontalo' => [
                    'name'    => 'Gorontalo',
                    'object'  => 'Hiu Paus Botubarani & Benteng Otanaha',
                    'photo'   => '/img/destinations/labuan-bajo.jpg',
                    'tagline' => 'Berenang bersama hiu paus jinak di perairan teluk',
                    'region'  => 'Sulawesi',
                ],
            ],
        ],
        'Maluku & Papua' => [
            'name'  => 'Maluku & Papua',
            'desc'  => 'Gugusan kepulauan rempah legendaris dan permata timur',
            'items' => [
                'Raja Ampat' => [
                    'name'    => 'Raja Ampat',
                    'object'  => 'Gugusan Karang Wayag & Piaynemo',
                    'photo'   => '/img/destinations/raja-ampat.jpg',
                    'tagline' => 'Surga bawah laut terkaya dan pulau karang zamrud',
                    'region'  => 'Maluku & Papua',
                ],
                'Banda Neira' => [
                    'name'    => 'Kepulauan Banda Neira',
                    'object'  => 'Benteng Belgica & Gunung Api Banda',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Pusat rempah pala bersejarah dan pesona bahari magis',
                    'region'  => 'Maluku & Papua',
                ],
                'Ambon' => [
                    'name'    => 'Ambon & Pantai Ora',
                    'object'  => 'Pantai Ora & Pintu Kota',
                    'photo'   => '/img/destinations/raja-ampat.jpg',
                    'tagline' => 'Maldives ala Indonesia dan alunan musik kota teluk',
                    'region'  => 'Maluku & Papua',
                ],
                'Jayapura' => [
                    'name'    => 'Jayapura & Danau Sentani',
                    'object'  => 'Danau Sentani & Teluk Youtefa',
                    'photo'   => '/img/destinations/danau-toba.jpg',
                    'tagline' => 'Danau berbukit teletubbies dan jembatan merah ikonik',
                    'region'  => 'Maluku & Papua',
                ],
                'Wamena' => [
                    'name'    => 'Lembah Baliem (Wamena)',
                    'object'  => 'Mumi Jiwika & Lembah Hijau',
                    'photo'   => '/img/destinations/lombok.jpg',
                    'tagline' => 'Lembah pegunungan tinggi dan tradisi suku Dani yang otentik',
                    'region'  => 'Maluku & Papua',
                ],
            ],
        ],
    ];

    /**
     * Comprehensive flat list of Indonesian tourist destinations for autocomplete.
     */
    public array $allIndonesia = [
        'Yogyakarta', 'Sleman', 'Bantul', 'Gunungkidul', 'Kulon Progo',
        'Bali', 'Ubud', 'Kuta', 'Seminyak', 'Canggu', 'Sanur', 'Uluwatu', 'Nusa Penida', 'Nusa Lembongan',
        'Bandung', 'Lembang', 'Ciwidey',
        'Malang', 'Kota Batu', 'Gunung Bromo', 'Taman Nasional Bromo Tengger Semeru',
        'Surabaya', 'Semarang', 'Solo / Surakarta', 'Banyuwangi', 'Kawah Ijen', 'Taman Nasional Baluran',
        'Jakarta', 'Kepulauan Seribu', 'Bogor', 'Depok', 'Tangerang', 'Tangerang Selatan', 'Bekasi', 'Puncak', 'Sukabumi', 'Cianjur', 'Cirebon',
        'Dieng', 'Wonosobo', 'Magelang', 'Candi Borobudur', 'Karimunjawa', 'Pekalongan',
        'Lombok', 'Gili Trawangan', 'Gili Air', 'Gili Meno', 'Mandalika', 'Gunung Rinjani',
        'Labuan Bajo', 'Pulau Komodo', 'Pulau Padar', 'Pulau Rinca', 'Ruteng', 'Bajawa', 'Ende', 'Kelimutu',
        'Sumba', 'Sumba Barat', 'Sumba Timur', 'Alor', 'Rote Ndao', 'Kupang',
        'Danau Toba', 'Pulau Samosir', 'Medan', 'Berastagi', 'Bukit Lawang', 'Nias',
        'Padang', 'Bukittinggi', 'Lembah Harau', 'Danau Maninjau', 'Mandeh', 'Mentawai',
        'Banda Aceh', 'Sabang / Pulau Weh', 'Takengon', 'Lhokseumawe',
        'Belitung', 'Tanjung Pandan', 'Bangka', 'Pangkal Pinang',
        'Batam', 'Bintan', 'Tanjung Pinang', 'Kepulauan Anambas', 'Natuna',
        'Palembang', 'Lampung', 'Pahawang', 'Krakatau', 'Jambi', 'Kerinci', 'Bengkulu', 'Pekanbaru',
        'Derawan', 'Maratua', 'Kakaban', 'Sangalaki', 'Berau',
        'Balikpapan', 'Samarinda', 'IKN Nusantara', 'Tenggarong',
        'Pontianak', 'Singkawang', 'Banjarmasin', 'Martapura', 'Palangkaraya', 'Tanjung Puting',
        'Makassar', 'Tana Toraja', 'Toraja Utara', 'Rammang-Rammang', 'Bulukumba', 'Tanjung Bira', 'Selayar',
        'Manado', 'Bunaken', 'Tomohon', 'Likupang', 'Bitung',
        'Wakatobi', 'Kendari', 'Pulau Labengki', 'Sombori', 'Baubau', 'Gorontalo', 'Palu', 'Luwuk', 'Togean',
        'Raja Ampat', 'Misool', 'Waigeo', 'Batanta', 'Salawati', 'Sorong',
        'Banda Neira', 'Ambon', 'Pantai Ora', 'Pulau Seram', 'Kepulauan Kei', 'Tual', 'Ternate', 'Tidore', 'Morotai',
        'Jayapura', 'Danau Sentani', 'Biak', 'Merauke', 'Wamena / Lembah Baliem', 'Timika', 'Nabire', 'Raja Ampat'
    ];

    /**
     * Get photo URL for a destination name.
     */
    public static function getPhoto(string $destination): string
    {
        $dests = (new self())->list;
        foreach ($dests as $key => $data) {
            if (stripos($destination, $key) !== false || stripos($key, $destination) !== false) {
                return $data['photo'];
            }
        }

        // Smart regional fallback
        $destLower = strtolower($destination);
        if (preg_match('/(papua|raja|ambon|banda|maluku|kei|morotai|sorong|sentani|jayapura)/i', $destLower)) {
            return '/img/destinations/raja-ampat.jpg';
        }
        if (preg_match('/(komodo|bajo|padar|flores|sumba|alor|timor|kupang|kelimutu)/i', $destLower)) {
            return '/img/destinations/labuan-bajo.jpg';
        }
        if (preg_match('/(sumatera|toba|samosir|padang|aceh|sabang|belitung|medan|palembang|lampung)/i', $destLower)) {
            return '/img/destinations/danau-toba.jpg';
        }
        if (preg_match('/(lombok|rinjani|gili|mandalika)/i', $destLower)) {
            return '/img/destinations/lombok.jpg';
        }
        if (preg_match('/(bali|ubud|kuta|sanur|uluwatu|penida)/i', $destLower)) {
            return '/img/destinations/bali.jpg';
        }
        if (preg_match('/(bandung|lembang|ciwidey|bogor|depok|bekasi|tangerang|jakarta|puncak|sukabumi|cianjur|cirebon|kawah)/i', $destLower)) {
            return '/img/destinations/bandung.jpg';
        }
        if (preg_match('/(malang|bromo|surabaya|banyuwangi|ijen|baluran)/i', $destLower)) {
            return '/img/destinations/malang.jpg';
        }
        if (preg_match('/(jogja|yogya|solo|semarang|dieng|borobudur|prambanan)/i', $destLower)) {
            return '/img/destinations/yogyakarta.jpg';
        }
        if (preg_match('/(banten|lebak|pandeglang|serang|cilegon|sawarna|baduy|anyer)/i', $destLower)) {
            return '/img/destinations/bandung.jpg';
        }

        // Deterministic balanced fallback across destinations so unlisted places don't look identical
        $palette = [
            '/img/destinations/bali.jpg',
            '/img/destinations/bandung.jpg',
            '/img/destinations/danau-toba.jpg',
            '/img/destinations/labuan-bajo.jpg',
            '/img/destinations/lombok.jpg',
            '/img/destinations/malang.jpg',
            '/img/destinations/raja-ampat.jpg',
            '/img/destinations/yogyakarta.jpg',
        ];
        $hashIdx = abs(crc32($destLower)) % count($palette);
        return $palette[$hashIdx];
    }

    /**
     * Get destination metadata or fallback.
     */
    public static function getMeta(string $destination): array
    {
        $dests = (new self())->list;
        foreach ($dests as $key => $data) {
            if (stripos($destination, $key) !== false || stripos($key, $destination) !== false) {
                return $data;
            }
        }

        $knownObjects = [
            'depok'     => 'Masjid Dian Al-Mahri & Danau UI, Depok',
            'jakarta'   => 'Monas & Kawasan Batavia, Jakarta',
            'bogor'     => 'Kebun Raya & Lembah Hijau Puncak, Bogor',
            'bekasi'    => 'Pusat Kota & Landmark Summarecon, Bekasi',
            'tangerang' => 'Kawasan BSD City & Alam Sutera, Tangerang',
            'surabaya'  => 'Jembatan Suramadu & Tugu Pahlawan, Surabaya',
            'semarang'  => 'Lawang Sewu & Kawasan Kota Lama Semarang',
            'solo'      => 'Kraton Kasunanan & Kampung Batik Laweyan, Solo',
        ];
        $destLower = strtolower($destination);
        foreach ($knownObjects as $k => $obj) {
            if (strpos($destLower, $k) !== false) {
                return [
                    'name'    => $destination,
                    'object'  => $obj,
                    'photo'   => self::getPhoto($destination),
                    'tagline' => 'Destinasi wisata memikat di nusantara',
                    'credit'  => 'Kelana Indonesia',
                ];
            }
        }

        return [
            'name'    => $destination,
            'object'  => $destination . ', Indonesia',
            'photo'   => self::getPhoto($destination),
            'tagline' => 'Destinasi wisata memikat di seluruh nusantara',
            'credit'  => 'Kelana Indonesia',
        ];
    }
}
