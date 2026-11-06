<?php

namespace App\Libraries\Llm;

class MockProvider implements LlmProviderInterface
{
    protected string $model = 'mock-kelana-v1';

    public function generate(string $prompt, array $options = []): array
    {
        $startTime = microtime(true);

        // Extract duration or destination from prompt if possible
        preg_match('/Destinasi:\s*(.+)/', $prompt, $destMatch);
        $destination = ! empty($destMatch[1]) ? trim($destMatch[1]) : 'Bali';

        preg_match('/\((\d+)\s*hari\)/', $prompt, $dayMatch);
        $days = ! empty($dayMatch[1]) ? (int) $dayMatch[1] : 3;
        if ($days < 1) $days = 1;
        if ($days > 7) $days = 7;

        // Dynamic destination-aware activities with explicit restaurant names, food/beverage menus, and landmark activities
        $destLower = strtolower($destination);

        if (strpos($destLower, 'jogja') !== false || strpos($destLower, 'yogya') !== false) {
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => 'Sarapan di Gudeg Yu Djum Wijilan 167', 'category' => 'food', 'loc' => 'Jl. Wijilan No. 167, Kraton, Yogyakarta', 'cost' => 45000, 'notes' => 'Menu: Nasi Gudeg Basah komplit telur bebek, tahu opor, krecek pedas & teh panas gula batu.'],
                    ['time' => '10:00', 'title' => 'Kunjungan Candi Prambanan & Kompleks Candi Sewu', 'category' => 'attraction', 'loc' => 'Bokoharjo, Prambanan, Sleman', 'cost' => 50000, 'notes' => 'Menelusuri relief kisah Ramayana, berfoto di pelataran Candi Siwa, dan sewa sepeda keliling taman.'],
                    ['time' => '12:45', 'title' => 'Makan Siang di Mangut Lele Mbah Marto', 'category' => 'food', 'loc' => 'Panggungharjo, Sewon, Bantul', 'cost' => 40000, 'notes' => 'Menu: Mangut Lele asap kuah santan pedas gurih, lalapan daun keningkir & es jeruk nipis.'],
                    ['time' => '15:00', 'title' => 'Eksplorasi Kraton Ngayogyakarta & Taman Sari', 'category' => 'attraction', 'loc' => 'Patehan, Kraton, Kota Yogyakarta', 'cost' => 25000, 'notes' => 'Menjelajahi lorong bawah tanah Sumur Gumuling, kolam pemandian putri raja, dan arsitektur peninggalan Sultan.'],
                    ['time' => '18:30', 'title' => 'Makan Malam & Ngopi di Kopi Klotok Pakem', 'category' => 'food', 'loc' => 'Jl. Kaliurang KM 16, Pakem, Sleman', 'cost' => 35000, 'notes' => 'Menu: Nasi Megono lodeh tempe, telur krispi dadar legendaris, pisang goreng tepung & kopi klotok panas.'],
                ],
                2 => [
                    ['time' => '08:00', 'title' => 'Sarapan Soto Bathok Mbah Katro', 'category' => 'food', 'loc' => 'Sambisari, Purwomartani, Kalasan, Sleman', 'cost' => 30000, 'notes' => 'Menu: Soto daging sapi kuah bening segar disajikan dalam tempurung kelapa + sate puyuh & tempe mendoan.'],
                    ['time' => '10:00', 'title' => 'Lava Tour Merapi dengan Jeep 4x4', 'category' => 'activity', 'loc' => 'Kaliurang, Sleman', 'cost' => 150000, 'notes' => 'Menyusuri jalur erupsi Merapi, singgah di Bunker Kaliadem, Museum Sisa Hartaku, dan manuver air Sungai Kalikuning.'],
                    ['time' => '13:00', 'title' => 'Makan Siang di Warung Kopi Merapi', 'category' => 'food', 'loc' => 'Petung, Kepuharjo, Cangkringan', 'cost' => 40000, 'notes' => 'Menu: Kopi arabika lereng Merapi, jadah bakar, mendoan hangat & nasi goreng mawut telur ceplok.'],
                    ['time' => '15:30', 'title' => 'Wisata Seni di Museum Ullen Sentalu', 'category' => 'attraction', 'loc' => 'Jl. Boyong KM 25, Kaliurang Barat', 'cost' => 50000, 'notes' => 'Menikmati tur berpemandu koleksi lukisan, syair cinta bangsawan Mataram, dan minuman herbal khas Ratu Mas.'],
                    ['time' => '19:00', 'title' => 'Makan Malam Angkringan Kopi Joss Lik Man', 'category' => 'food', 'loc' => 'Jl. Pasar Kembang, Sosromenduran, Malioboro', 'cost' => 30000, 'notes' => 'Menu: Nasi kucing sambal teri, sate usus bakar kecap, ceker pedas & Kopi Joss arang membara.'],
                ],
            ];
        } elseif (strpos($destLower, 'bajo') !== false || strpos($destLower, 'komodo') !== false) {
            $pool = [
                1 => [
                    ['time' => '07:30', 'title' => 'Sarapan Roti & Kopi Flores di Carpenter Cafe', 'category' => 'food', 'loc' => 'Jl. Soekarno Hatta, Labuan Bajo', 'cost' => 50000, 'notes' => 'Menu: Sourdough toast telur mata sapi, alpukat tumbuk & seduhan manual brew kopi Flores Bajawa.'],
                    ['time' => '09:30', 'title' => 'Trekking Puncak Pulau Padar Teluk Tiga Warna', 'category' => 'attraction', 'loc' => 'Taman Nasional Komodo, Manggarai Barat', 'cost' => 150000, 'notes' => 'Mendaki 800 anak tangga kayu menuju gardu pandang panorama 3 teluk berpasir putih, merah muda, dan hitam.'],
                    ['time' => '13:00', 'title' => 'Makan Siang di Atas Kapal Phinisi & Santai di Pink Beach', 'category' => 'food', 'loc' => 'Pantai Merah (Pink Beach), TN Komodo', 'cost' => 80000, 'notes' => 'Menu: Ikan cakalang bakar rica, sayur tumis buncis, nasi gurih hangat, buah potong segar & kelapa muda.'],
                    ['time' => '15:00', 'title' => 'Snorkeling Bersama Ikan Pari Manta di Manta Point', 'category' => 'activity', 'loc' => 'Manta Point Karang Makassar, TN Komodo', 'cost' => 100000, 'notes' => 'Berenang menyusuri arus laut jernih mengamati kawanan pari manta raksasa (Manta alfredi) yang anggun.'],
                    ['time' => '19:00', 'title' => 'Makan Malam Seafood di Kampung Ujung Labuan Bajo', 'category' => 'food', 'loc' => 'Pusat Kuliner Kampung Ujung, Labuan Bajo', 'cost' => 110000, 'notes' => 'Menu: Ikan kakap merah bakar bumbu jimbaran, cumi goreng tepung saus padang & cah kangkung terasi.'],
                ],
            ];
        } elseif (strpos($destLower, 'depok') !== false || strpos($destLower, 'sawangan') !== false || strpos($destLower, 'margonda') !== false) {
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => 'Sarapan di Nasi Uduk Betawi Pondok Cina', 'category' => 'food', 'loc' => 'Jl. Margonda Raya No. 12, Pondok Cina, Beji, Depok', 'cost' => 35000, 'notes' => 'Menu: Nasi uduk gurih daun pandan, semur jengkol dan tahu gurih, bihun goreng & teh tawar hangat.'],
                    ['time' => '10:00', 'title' => 'Eksplorasi Hutan Kota & Danau Kenanga UI', 'category' => 'attraction', 'loc' => 'Kawasan Kampus Universitas Indonesia, Beji, Depok', 'cost' => 15000, 'notes' => 'Menyusuri jalur pedestrian hijau di bawah rimbun pohon Hutan Kota UI, bersantai tepi danau, dan sewa sepeda keliling kampus.'],
                    ['time' => '12:30', 'title' => 'Makan Siang Iga Bakar & Soto Betawi Margonda', 'category' => 'food', 'loc' => 'Jl. Margonda Raya No. 450, Kemiri Muka, Beji, Depok', 'cost' => 60000, 'notes' => 'Menu: Iga bakar madu pedas gurih, kuah soto betawi santan rempah hangat, emping melinjo & es kelapa muda.'],
                    ['time' => '15:00', 'title' => 'Agrowisata Edukasi D\'Kandang Amazing Farm', 'category' => 'activity', 'loc' => 'Jl. Pasir Putih No. 40, Sawangan, Depok', 'cost' => 45000, 'notes' => 'Interaksi memberi makan kelinci dan kambing etawa, belajar hidroponik, wahana berkuda santai, dan menikmati yoghurt segar.'],
                    ['time' => '18:30', 'title' => 'Makan Malam & Ngopi di Kopi Nako Margonda', 'category' => 'food', 'loc' => 'Jl. Margonda Raya No. 38, Kemiri Muka, Beji, Depok', 'cost' => 45000, 'notes' => 'Menu: Nasi bogana komplit, pisang goreng karamel gula aren & es kopi nako dingin.'],
                ],
                2 => [
                    ['time' => '08:30', 'title' => 'Sarapan Bubur Ayam Spesial Margonda', 'category' => 'food', 'loc' => 'Jl. Margonda Raya No. 320, Beji, Depok', 'cost' => 25000, 'notes' => 'Menu: Bubur ayam kuah kuning hangat, suwiran ayam kampung, cakwe krispi, sate telur puyuh & emping.'],
                    ['time' => '10:30', 'title' => 'Piknik & Rekreasi di Taman Rekreasi Wiladatika', 'category' => 'attraction', 'loc' => 'Jl. Jambore No. 1, Harjamukti, Cimanggis, Depok', 'cost' => 20000, 'notes' => 'Menjelajahi taman bunga asri, bermain sepeda air di danau buatan, dan berjalan santai di bawah rindang pohon pinus.'],
                    ['time' => '13:00', 'title' => 'Makan Siang Masakan Sunda di Saung Talaga Depok', 'category' => 'food', 'loc' => 'Jl. Raya Sawangan No. 1, Pancoran Mas, Depok', 'cost' => 65000, 'notes' => 'Menu: Ikan gurame bakar bumbu cobek dadak, karedok segar, nasi liwet kastrol komplit & es kelapa batok.'],
                    ['time' => '15:30', 'title' => 'Wisata Religi & Arsitektur Masjid Kubah Emas Dian Al-Mahri', 'category' => 'attraction', 'loc' => 'Jl. Raya Meruyung, Meruyung, Limo, Depok', 'cost' => 10000, 'notes' => 'Mengagumi kemegahan 5 kubah berlapis emas 24 karat, interior marmer hiasan relief megah, dan taman air mancur asri.'],
                    ['time' => '19:00', 'title' => 'Makan Malam & Nongkrong di Artivator Cafe Depok', 'category' => 'food', 'loc' => 'Jl. Pemuda No. 86, Depok Lama, Pancoran Mas, Depok', 'cost' => 50000, 'notes' => 'Menu: Pasta aglio olio cakalang, singkong goreng sambal roa, serta mocktail segar di galeri seni bernuansa vintage kolonial.'],
                ],
            ];
        } else {
            // Default to Bali & authentic Indonesian destinations
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => 'Sarapan di Warung Mak Beng Sanur', 'category' => 'food', 'loc' => 'Pantai Sanur, Jl. Hang Tuah No.45, Denpasar Selatan', 'cost' => 55000, 'notes' => 'Menu: Sup kepala ikan laut kuah kuning pedas gurih, ikan laut goreng tepung renyah, sambal terasi bejek & es jeruk nipis.'],
                    ['time' => '10:00', 'title' => 'Kunjungan & Ritual Melukat di Pura Tirta Empul', 'category' => 'attraction', 'loc' => 'Tampaksiring, Kabupaten Gianyar, Bali', 'cost' => 50000, 'notes' => 'Mengenakan kain sarung tradisional, mengikuti ritual penyucian diri di pancuran mata air suci kuno peninggalan abad ke-10.'],
                    ['time' => '12:45', 'title' => 'Makan Siang di Nasi Ayam Kedewatan Ibu Mangku Ubud', 'category' => 'food', 'loc' => 'Jl. Raya Kedewatan No.18, Ubud, Gianyar', 'cost' => 45000, 'notes' => 'Menu: Nasi campur ayam suwir bumbu betutu pedas, sate lilit ikan tenggiri, sayur urap lawar kacang panjang & es teh leci.'],
                    ['time' => '15:00', 'title' => 'Jelajah Teras Sawah Hijau Tegalalang & Aloha Swing', 'category' => 'activity', 'loc' => 'Tegalalang, Ubud, Kabupaten Gianyar', 'cost' => 60000, 'notes' => 'Menyusuri jalan setapak pematang sawah terasering berundak, menikmati udara sejuk pedesaan, dan sesi foto ayunan berlatar lembah.'],
                    ['time' => '18:30', 'title' => 'Makan Malam Seafood Bakar Jimbaran di Menega Cafe', 'category' => 'food', 'loc' => 'Pantai Muaya, Jimbaran, Kuta Selatan', 'cost' => 125000, 'notes' => 'Menu: Udang windu bakar saus madu, ikan kerapu bakar arang, kerang saus tiram, sambal matah Bali & air kelapa muda batok.'],
                ],
                2 => [
                    ['time' => '08:30', 'title' => 'Sarapan Sehat di Crumb & Coaster Kuta', 'category' => 'food', 'loc' => 'Jl. Benesari No.2E, Kuta, Badung', 'cost' => 65000, 'notes' => 'Menu: Smoothie bowl buah naga tropis dengan topping chia seeds, granola panggang, roti panggang alpukat & kopi latte.'],
                    ['time' => '10:30', 'title' => 'Wisata Tebing Karang & Pantai Pasir Putih Melasti', 'category' => 'attraction', 'loc' => 'Ungasan, Kuta Selatan, Kabupaten Badung', 'cost' => 40000, 'notes' => 'Melintasi jalan tebing kapur terbelah yang megah, berenang di air laut toska berombak tenang, dan relaksasi di tepi pantai.'],
                    ['time' => '13:00', 'title' => 'Makan Siang di Warung Nasi Pedas Ibu Andika', 'category' => 'food', 'loc' => 'Jl. Blambangan No.55, Kuta, Badung', 'cost' => 40000, 'notes' => 'Menu: Nasi campur pilihan mandiri dengan sambal setan pedas nampol, usus goreng krispi, kulit ayam renyah & tumis tempe manis.'],
                    ['time' => '16:30', 'title' => 'Sunset & Pertunjukan Tari Kecak di Tebing Uluwatu', 'category' => 'attraction', 'loc' => 'Pura Luhur Uluwatu, Pecatu, Kuta Selatan', 'cost' => 150000, 'notes' => 'Menyaksikan pertunjukan magis drama tari Kecak kolosal berlatar senja matahari tenggelam di cakrawala Samudra Hindia.'],
                    ['time' => '19:30', 'title' => 'Nongkrong Santai di Single Fin Sunset Bar', 'category' => 'food', 'loc' => 'Pantai Suluban, Pecatu, Kuta Selatan', 'cost' => 75000, 'notes' => 'Menu: Pizza tipis panggang kayu bakar, nachos keju mozarella meleleh, mocktail mojito markisa segar & alunan musik akustik.'],
                ],
            ];
        }

        for ($d = 1; $d <= $days; $d++) {
            $dayActs = $pool[$d] ?? $pool[1];
            foreach ($dayActs as $act) {
                $itinerary[] = [
                    'day'            => $d,
                    'time'           => $act['time'],
                    'title'          => $act['title'],
                    'location'       => $act['loc'],
                    'category'       => $act['category'],
                    'estimated_cost' => $act['cost'],
                    'notes'          => $act['notes'],
                ];
            }
        }

        $worstCases = [
            [
                'scenario'    => 'Cuaca ekstrem / hujan lebat di area wisata luar ruangan',
                'impact'      => 'Aktivitas pantai, trekking bukit, atau snorkeling menjadi tidak aman',
                'backup_plan' => 'Beralih ke kunjungan Museum Blanco Renaissance & Galeri Seni Neka di Ubud yang bertema budaya indoor',
            ],
            [
                'scenario'    => 'Kemacetan parah di jalur utama wisata saat sore hari',
                'impact'      => 'Waktu tempuh molor dan berpotensi terlambat menyaksikan sunset',
                'backup_plan' => 'Gunakan rute alternatif pedesaan atau singgah santai di kafe panorama terdekat sambil menunggu jam macet mereda',
            ],
            [
                'scenario'    => 'Warung makan legendaris kehabisan stok menu favorit',
                'impact'      => 'Tidak dapat menikmati menu utama yang direncanakan',
                'backup_plan' => 'Kunjungi warung kuliner autentik cabang terdekat atau pusat jajanan pasar malam tradisional dengan rating tinggi',
            ],
        ];

        $packing = [
            ['category' => 'Pakaian', 'item_name' => 'Kaus katun tipis / bahan dry-fit (4 pcs)'],
            ['category' => 'Pakaian', 'item_name' => 'Kemeja linen santai / kemeja pantai (2 pcs)'],
            ['category' => 'Pakaian', 'item_name' => 'Celana pendek kasual & celana panjang ringan (3 pcs)'],
            ['category' => 'Kesehatan', 'item_name' => 'Sunscreen wajah & badan SPF 50+ reef-safe (100ml)'],
            ['category' => 'Kesehatan', 'item_name' => 'Obat pribadi: Tolak Angin, Antimo, paracetamol, & obat tetes mata'],
            ['category' => 'Elektronik', 'item_name' => 'Powerbank 10.000 mAh & kabel data type-C cadangan'],
            ['category' => 'Dokumen', 'item_name' => 'KTP fisik, kartu e-toll / uang elektronik, & uang tunai pecahan kecil'],
            ['category' => 'Perlengkapan', 'item_name' => 'Kacamata hitam polarized UV400 & topi rimba pelindung panas'],
            ['category' => 'Perlengkapan', 'item_name' => 'Dry bag 10L tahan air untuk perlindungan gawai'],
            ['category' => 'Perlengkapan', 'item_name' => 'Payung lipat kecil & sandal jepit anti-selip'],
        ];

        $data = [
            'destination' => $destination,
            'summary'     => "Rencana liburan terkurasi {$days} hari ke {$destination} dengan jadwal rinci, rekomendasi rumah makan legendaris beserta menu spesifik, dan spot wisata terverifikasi.",
            'itinerary'   => $itinerary,
            'worst_cases' => $worstCases,
            'packing'     => $packing,
        ];

        $rawText = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $durationMs = (int) round((microtime(true) - $startTime) * 1000);

        return [
            'raw_text'          => $rawText,
            'parsed_json'       => $data,
            'prompt_tokens'     => 120,
            'completion_tokens' => 450,
            'duration_ms'       => $durationMs > 0 ? $durationMs : 15,
            'provider'          => $this->getProviderName(),
            'model'             => $this->getModelName(),
        ];
    }

    public function getProviderName(): string
    {
        return 'mock';
    }

    public function getModelName(): string
    {
        return $this->model;
    }
}
