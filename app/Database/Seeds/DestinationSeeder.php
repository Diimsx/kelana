<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DestinationSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();
        $table = $db->table('destinations');

        $destinations = [
            [
                'slug'             => 'bali',
                'name'             => 'Bali (Pulau Dewata)',
                'region'           => 'Bali & Nusa Tenggara',
                'category'         => 'Bahari',
                'object'           => 'Pura Ulun Danu Beratan & Ubud',
                'photo'            => '/img/destinations/bali.jpg',
                'tagline'          => 'Pantai tropis, pura magis, terasering sawah, dan senja memukau',
                'description'      => 'Bali adalah destinasi kelas dunia yang memadukan keindahan alam tropis, pantai pasir putih, ombak selancar terbaik, dan kekayaan spiritual Hindu Dharma yang kental. Dari seni dan yoga di Ubud, sunset di Uluwatu, hingga nightlife Seminyak.',
                'best_season'      => 'Mei - September (Musim Kemarau)',
                'avg_cost_per_day' => 450000,
                'avg_rating'       => 4.90,
                'review_count'     => 128,
                'highlights'       => json_encode([
                    'Menyaksikan tari Kecak saat matahari terbenam di Tebing Uluwatu',
                    'Eksplorasi teras sawah hijau Tegalalang dan monkey forest di Ubud',
                    'Snorkeling bersama ikan pari Manta di Nusa Penida',
                    'Menikmati keheningan magis Pura Ulun Danu di tepi Danau Beratan Bedugul'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Sewa skuter matik untuk transportasi paling efisien menghindari macet',
                    'Gunakan pakaian sopan (sarung/selendang) saat memasuki area suci pura',
                    'Selalu bawa uang tunai kecil untuk retribusi parkir dan warung lokal',
                    'Waktu terbaik mengunjungi pura adalah pagi hari sebelum rombongan bus wisata tiba'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'yogyakarta',
                'name'             => 'Yogyakarta & Sekitarnya',
                'region'           => 'Jawa',
                'category'         => 'Budaya',
                'object'           => 'Candi Prambanan & Kraton Ngayogyakarta',
                'photo'            => '/img/destinations/yogyakarta.jpg',
                'tagline'          => 'Pusat kebudayaan Jawa, candi megah, gudeg, dan seni kontemporer',
                'description'      => 'Yogyakarta menyuguhkan perpaduan tradisi adiluhung Kraton Jawa dengan energi muda kota pelajar. Berdekatan dengan mahakarya dunia Candi Prambanan dan Borobudur, Jogja adalah surga bagi pencinta sejarah, budaya, dan kuliner terjangkau.',
                'best_season'      => 'Juni - Oktober',
                'avg_cost_per_day' => 250000,
                'avg_rating'       => 4.88,
                'review_count'     => 94,
                'highlights'       => json_encode([
                    'Sunrise spektakuler dengan siluet Borobudur dari Punthuk Setumbu',
                    'Wisata kuliner malam gudeg basah legendaris di Wijilan',
                    'Menelusuri sejarah keemasan wangsa Mataram di Candi Prambanan',
                    'Nongkrong menikmati kopi joss arang di pinggir rel stasiun Tugu'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Beli tiket terusan Borobudur & Prambanan secara online untuk harga lebih hemat',
                    'Gunakan Trans Jogja atau ojek online untuk mobilitas hemat di pusat kota',
                    'Kunjungi Jalan Malioboro pada malam hari saat trotoar dipenuhi seniman musik jalanan'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'labuan-bajo',
                'name'             => 'Labuan Bajo & TN Komodo',
                'region'           => 'Bali & Nusa Tenggara',
                'category'         => 'Bahari',
                'object'           => 'Pulau Padar & Habitat Komodo',
                'photo'            => '/img/destinations/labuan-bajo.jpg',
                'tagline'          => 'Gugusan pulau purba karang, habitat naga komodo, dan Pink Beach',
                'description'      => 'Gerbang utama menuju Taman Nasional Komodo, salah satu situs warisan dunia UNESCO. Labuan Bajo menyajikan lanskap pulau bukit savana berkarang, pantai pasir merah muda, dan pengalaman Live On Board (LOB) kapal phinisi berbintang.',
                'best_season'      => 'April - Desember',
                'avg_cost_per_day' => 950000,
                'avg_rating'       => 4.95,
                'review_count'     => 82,
                'highlights'       => json_encode([
                    'Trekking puncak Pulau Padar dengan pemandangan 3 teluk warna pasir berbeda',
                    'Melihat komodo liar di habitat aslinya di Pulau Rinca atau Komodo',
                    'Berenang santai di Pink Beach yang berwarna merah muda merona',
                    'Snorkeling bersama belasan Manta Ray di Manta Point'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Ambil paket Live on Board (LOB) 3D2N untuk pengalaman terlengkap dan paling bernilai',
                    'Siapkan sepatu trekking yang nyaman dengan grip kuat untuk mendaki bukit Padar',
                    'Selalu patuhi instruksi Ranger Komodo dan jangan berjalan terpisah dari rombongan'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'raja-ampat',
                'name'             => 'Raja Ampat',
                'region'           => 'Maluku & Papua',
                'category'         => 'Bahari',
                'object'           => 'Kepulauan Karang Wayag & Piaynemo',
                'photo'            => '/img/destinations/raja-ampat.jpg',
                'tagline'          => 'Ibukota terumbu karang planet bumi dengan pulau karst zamrud',
                'description'      => 'Memiliki lebih dari 75% spesies karang dunia, Raja Ampat di Papua Barat Daya adalah mahakarya alam laut paling murni di muka bumi. Lanskap bukit karst hijau yang menyembul dari air laut toska jernih menciptakan panorama yang tiada duanya.',
                'best_season'      => 'Oktober - April (Laut Tenang)',
                'avg_cost_per_day' => 1500000,
                'avg_rating'       => 4.98,
                'review_count'     => 67,
                'highlights'       => json_encode([
                    'Menikmati keindahan ikonik gugusan pulau karst dari gardu pandang Piaynemo',
                    'Diving di Cape Kri yang memegang rekor dunia jumlah spesies ikan per-selam',
                    'Berenang bersama pari manta raksasa di Manta Sandy',
                    'Melihat burung Cenderawasih merah menari saat fajar di Pulau Gam'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Wajib membeli Kartu Jasa Lingkungan (Pin Raja Ampat) di kantor Waisai',
                    'Bawa tabir surya aman karang (reef-safe sunscreen) dan dry bag anti air',
                    'Inap di homestay warga lokal untuk merasakan kehangatan budaya setempat'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'malang-bromo',
                'name'             => 'Malang & Bromo',
                'region'           => 'Jawa',
                'category'         => 'Pegunungan',
                'object'           => 'Kawah Bromo & Bukit Teletubbies',
                'photo'            => '/img/destinations/malang.jpg',
                'tagline'          => 'Lautan pasir vulkanik Bromo, udara sejuk apel, dan nuansa kolonial',
                'description'      => 'Kombinasi sempurna antara dinginnya petualangan jeep lautan pasir Gunung Bromo dengan suasana kota Malang & Kota Batu yang sejuk, dipenuhi taman hiburan, kebun apel, dan sejarah kolonial Belanda yang memesona.',
                'best_season'      => 'Juli - September',
                'avg_cost_per_day' => 320000,
                'avg_rating'       => 4.85,
                'review_count'     => 112,
                'highlights'       => json_encode([
                    'Sunrise spektakuler berkabut dari Penanjakan 1 Bromo',
                    'Mendaki 250 anak tangga menuju bibir kawah aktif Bromo yang bergemuruh',
                    'Foto estetik di Pasir Berbisik dan Bukit Savana Teletubbies',
                    'Memetik apel hijau langsung dari pohon di perkebunan Kota Batu'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Bawa jaket tebal windbreaker, sarung tangan, dan kupluk karena suhu subuh bisa 5°C',
                    'Sewa jeep 4x4 dari desa Tosari atau Cemoro Lawang untuk akses aman ke kaldera',
                    'Gunakan masker kain untuk melindungi pernapasan dari debu pasir vulkanik halus'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'bandung',
                'name'             => 'Bandung & Priangan',
                'region'           => 'Jawa',
                'category'         => 'Pegunungan',
                'object'           => 'Kawah Putih Ciwidey & Lembang',
                'photo'            => '/img/destinations/bandung.jpg',
                'tagline'          => 'Kota kembang sejuk berbalut kafe estetik, kawah belerang, dan mode',
                'description'      => 'Paris van Java yang tersohor dengan hawa pegunungannya yang segar, arsitektur Art Deco peninggalan Hindia Belanda, wisata kawah belerang Ciwidey, kebun teh Tangkuban Parahu, dan deretan kafe kuliner kreatif paling happening.',
                'best_season'      => 'Sepanjang Tahun (Hindari Weekend Macet)',
                'avg_cost_per_day' => 350000,
                'avg_rating'       => 4.76,
                'review_count'     => 89,
                'highlights'       => json_encode([
                    'Menyaksikan keindahan magis danau belerang toska di Kawah Putih Ciwidey',
                    'Relaksasi berendam air panas alami di pemandian Ciater di bawah rimbun pohon teh',
                    'Mencicipi aneka jajanan sunda legendaris di Punclut dan Jalan Cibadak',
                    'Berbelanja factory outlet dan nongkrong di kafe panorama Dago Atas'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Gunakan Kereta Cepat Whoosh dari Jakarta (hanya 30-45 menit)',
                    'Pilih hari kerja (weekday) untuk menghindari kepadatan lalu lintas di Lembang & Ciwidey',
                    'Bawa payung lipat karena hujan gerimis khas Priangan sering turun mendadak'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'lombok',
                'name'             => 'Lombok & Gili',
                'region'           => 'Bali & Nusa Tenggara',
                'category'         => 'Bahari',
                'object'           => 'Gunung Rinjani, Mandalika & Tiga Gili',
                'photo'            => '/img/destinations/lombok.jpg',
                'tagline'          => 'Danau kawah megah Segara Anak, sirkuit kelas dunia, dan pulau bebas polusi',
                'description'      => 'Tetangga Bali yang lebih tenang dan alami. Menawarkan keindahan puncak gunung berapi tertinggi kedua di Indonesia (Rinjani), pantai pasir merica di Mandalika, serta suasana pulau bebas kendaraan bermotor di Gili Trawangan, Meno, dan Air.',
                'best_season'      => 'Mei - September',
                'avg_cost_per_day' => 420000,
                'avg_rating'       => 4.87,
                'review_count'     => 75,
                'highlights'       => json_encode([
                    'Pendakian epik ke puncak Rinjani dan danau vulkanik Segara Anak',
                    'Bersepeda santai mengelilingi Gili Trawangan saat senja tanpa bising knalpot',
                    'Berenang bersama penyu laut liar di perairan tenang Gili Meno',
                    'Mengunjungi desa adat tenun suku Sasak Sade yang kaya filosofi'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Naik public boat dari Pelabuhan Bangsal untuk menyeberang murah ke Tiga Gili',
                    'Coba kuliner khas Ayam Taliwang asli dengan tingkat pedas yang bisa disesuaikan',
                    'Hormati kearifan lokal masyarakat Sasak saat berkunjung ke desa adat'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'danau-toba',
                'name'             => 'Danau Toba & Pulau Samosir',
                'region'           => 'Sumatera',
                'category'         => 'Alam',
                'object'           => 'Kaldera Toba & Desa Adat Tomok',
                'photo'            => '/img/destinations/danau-toba.jpg',
                'tagline'          => 'Danau vulkanik terbesar di dunia berbalut kekayaan pusaka Batak',
                'description'      => 'Terbentuk dari letusan supervolcano puluhan ribu tahun lalu, Danau Toba kini menjadi UNESCO Global Geopark dengan danau kawah raksasa dan pulau Samosir di tengahnya. Kaya akan arsitektur Rumah Bolon, tenun ulos, dan pemandangan perbukitan hijau.',
                'best_season'      => 'Mei - September',
                'avg_cost_per_day' => 300000,
                'avg_rating'       => 4.82,
                'review_count'     => 64,
                'highlights'       => json_encode([
                    'Menatap kemegahan Air Terjun Sipiso-piso yang jatuh ke danau dari ketinggian 120 meter',
                    'Melihat pertunjukan boneka Sigale-gale dan makam raja-raja Batak di Tomok',
                    'Bermalam di resor tepi danau kawasan Tuk-tuk dengan udara sejuk pegunungan',
                    'Menikmati panorama 360 derajat Danau Toba dari Bukit Holbung (Bukit Teletubbies)'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Terbang langsung ke Bandara Internasional Silangit (DTB) untuk akses tercepat',
                    'Sewa sepeda motor di Samosir untuk mengeksplorasi seluruh keliling pulau dengan bebas',
                    'Beli kain tenun ulos asli langsung dari penenun tradisional di Desa Lumban Suhi'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'banda-neira',
                'name'             => 'Kepulauan Banda Neira',
                'region'           => 'Maluku & Papua',
                'category'         => 'Budaya',
                'object'           => 'Benteng Belgica & Gunung Api Banda',
                'photo'            => '/img/destinations/banda-neira.jpg',
                'tagline'          => 'Pusat rempah pala dunia nan legendaris dan surga bahari yang terpencil',
                'description'      => 'Jangan mati sebelum ke Banda Neira! Kepulauan bersejarah perebutan rempah pala antara penjajah Eropa ini menawarkan benteng kolonial megah, panorama Gunung Api Banda di tengah laut, dan terumbu karang bawah laut yang tumbuh di atas aliran lava purba.',
                'best_season'      => 'Oktober - Desember & Maret - April',
                'avg_cost_per_day' => 600000,
                'avg_rating'       => 4.96,
                'review_count'     => 48,
                'highlights'       => json_encode([
                    'Melihat sunset berlatar siluet Gunung Api dari Benteng Belgica peninggalan VOC',
                    'Snorkeling di Lava Flow dengan karang meja yang tumbuh sangat subur',
                    'Mengunjungi perkebunan pala tertua dan rumah pengasingan Bung Hatta & Sutan Sjahrir',
                    'Berenang bersama kawanan lumba-lumba liar di Laut Banda'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Cek jadwal kapal Pelni (KM Pangrango/Nggapulu) atau fast boat dari Ambon jauh hari',
                    'Kunjungi saat musim teduh (Ombak tenang) di bulan Oktober-November',
                    'Cicipi selai pala asli dan teh rempah hangat khas Banda'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'tana-toraja',
                'name'             => 'Tana Toraja & Makassar',
                'region'           => 'Sulawesi',
                'category'         => 'Budaya',
                'object'           => 'Desa Kete Kesu & Tebing Batu Lemo',
                'photo'            => '/img/destinations/tana-toraja.jpg',
                'tagline'          => 'Arsitektur tongkonan agung, upacara adat rambu solo, dan tebing kubur batu',
                'description'      => 'Destinasi antropologi budaya paling memukau di Indonesia. Masyarakat Toraja memiliki filosofi hidup dan kematian yang unik, diekspresikan lewat rumah adat Tongkonan dengan atap berbentuk perahu, makam gantung batu pahat, dan kopi arabika Toraja kelas dunia.',
                'best_season'      => 'Juli - September (Musim Rambu Solo)',
                'avg_cost_per_day' => 380000,
                'avg_rating'       => 4.86,
                'review_count'     => 52,
                'highlights'       => json_encode([
                    'Menyaksikan kemegahan rumah adat Tongkonan kuno di perkampungan Kete Kesu',
                    'Melihat makam tebing batu purba dan patung kayu Tau-tau di Lemo & Londa',
                    'Menikmati keindahan negeri di atas awan Lololai yang memutih saat fajar',
                    'Menikmati kuliner khas coto Makassar dan kopi Toraja asli yang harum'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Naik bus malam sleeper dari Makassar ke Rantepao (Toraja) dengan durasi 8-9 jam',
                    'Gunakan jasa pemandu lokal Toraja agar dapat memahami etika dan makna ritual adat',
                    'Berikan cenderamata atau rokok/kopi kepada keluarga yang sedang berduka saat hadir di Rambu Solo'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'belitung',
                'name'             => 'Pulau Belitung (Laskar Pelangi)',
                'region'           => 'Sumatera',
                'category'         => 'Bahari',
                'object'           => 'Pantai Tanjung Tinggi & Pulau Lengkuas',
                'photo'            => '/img/destinations/belitung.jpg',
                'tagline'          => 'Batuan granit raksasa purba, pantai toska jernih, dan jejak Laskar Pelangi',
                'description'      => 'UNESCO Global Geopark yang terkenal berkat novel dan film legendaris Laskar Pelangi. Pantai-pantai di Belitung dihiasi formasi batu granit raksasa setinggi puluhan meter, air laut yang tenang sejernih kristal, dan mercusuar peninggalan Belanda.',
                'best_season'      => 'Maret - Oktober',
                'avg_cost_per_day' => 360000,
                'avg_rating'       => 4.84,
                'review_count'     => 58,
                'highlights'       => json_encode([
                    'Menapaki bebatuan granit raksasa di Pantai Tanjung Tinggi',
                    'Island hopping ke Pulau Lengkuas dan naik ke mercusuar tahun 1882',
                    'Menyaksikan keindahan Danau Kaolin yang berwarna biru safir',
                    'Menikmati mie Belitung kuah udang kental dan kopi saring Manggar'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Penerbangan langsung dari Jakarta ke Tanjung Pandan hanya 45 menit',
                    'Sewa perahu tradisional dari Pantai Tanjung Kelayang untuk island hopping setengah hari',
                    'Bawa sepatu karang (water shoes) saat berjalan di antara bebatuan pantai'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
            [
                'slug'             => 'derawan',
                'name'             => 'Kepulauan Derawan & Maratua',
                'region'           => 'Kalimantan',
                'category'         => 'Bahari',
                'object'           => 'Danau Ubur-ubur Kakaban & Labuan Cermin',
                'photo'            => '/img/destinations/derawan.jpg',
                'tagline'          => 'Berenang bersama ubur-ubur tanpa sengat dan penyu hijau raksasa',
                'description'      => 'Permata bahari di Kalimantan Timur yang terdiri dari Derawan, Sangalaki, Kakaban, dan Maratua. Terkenal di kalangan penyelam internasional karena Danau Kakaban yang dihuni jutaan ubur-ubur jinak tanpa sengat dan populasi penyu hijau terbesar.',
                'best_season'      => 'April - Oktober',
                'avg_cost_per_day' => 850000,
                'avg_rating'       => 4.92,
                'review_count'     => 45,
                'highlights'       => json_encode([
                    'Sensasi berenang santai di danau air asin Kakaban bersama ribuan ubur-ubur emas',
                    'Melihat pari manta elang raksasa makan plankton di Sangalaki',
                    'Berenang di danau dua rasa Labuan Cermin yang begitu jernih seperti cermin kaca',
                    'Melihat penyu hijau bertelur di tepi pantai Derawan pada malam hari'
                ], JSON_UNESCAPED_UNICODE),
                'travel_tips'      => json_encode([
                    'Dilarang menggunakan tabir surya dan fin/kaki katak saat berenang di Danau Kakaban',
                    'Akses tercepat adalah terbang via Bandara Kalimarau di Berau atau Bandara Maratua',
                    'Bawa uang tunai cukup karena fasilitas ATM sangat terbatas di kepulauan'
                ], JSON_UNESCAPED_UNICODE),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ],
        ];

        foreach ($destinations as $dest) {
            $existing = $table->where('slug', $dest['slug'])->get()->getRow();
            if ($existing) {
                $table->where('slug', $dest['slug'])->update($dest);
            } else {
                $table->insert($dest);
            }
        }

        // 2. SEED INITIAL REVIEWS
        $reviewsTable = $db->table('reviews');
        $usersTable   = $db->table('users');

        $userDimas = $usersTable->where('username', 'dimas')->get()->getRow();
        $userNisa  = $usersTable->where('username', 'traveler_nisa')->get()->getRow();
        $userAdmin = $usersTable->where('username', 'superadmin')->get()->getRow();

        if ($userDimas && $userNisa) {
            $sampleReviews = [
                [
                    'user_id'          => $userDimas->id,
                    'destination_slug' => 'bali',
                    'rating'           => 5,
                    'title'            => 'Pengalaman Spiritual dan Senja Terbaik di Uluwatu',
                    'body'             => 'Bali tidak pernah gagal membuat takjub. Saya menggunakan itinerary dari KELANA selama 4 hari 3 malam di Bali. Waktu di Ubud sangat tenang dan sunset di Uluwatu dengan tarian Kecak beneran magis!',
                    'visit_date'       => 'Oktober 2026',
                    'helpful_count'    => 14,
                    'created_at'       => date('Y-m-d H:i:s', strtotime('-10 days')),
                    'updated_at'       => date('Y-m-d H:i:s', strtotime('-10 days')),
                ],
                [
                    'user_id'          => $userNisa->id,
                    'destination_slug' => 'bali',
                    'rating'           => 5,
                    'title'            => 'Kafe Estetik di Canggu & Senja Tenang di Sanur',
                    'body'             => 'Bagi pencinta fotografi dan kuliner sehat, Bali adalah surga. Recomended banget coba jalan pagi di pantai Sanur saat matahari terbit!',
                    'visit_date'       => 'September 2026',
                    'helpful_count'    => 8,
                    'created_at'       => date('Y-m-d H:i:s', strtotime('-15 days')),
                    'updated_at'       => date('Y-m-d H:i:s', strtotime('-15 days')),
                ],
                [
                    'user_id'          => $userDimas->id,
                    'destination_slug' => 'labuan-bajo',
                    'rating'           => 5,
                    'title'            => 'Puncak Pulau Padar Sangat Spektakuler!',
                    'body'             => 'Pemandangan dari puncak Padar benar-benar seperti di planet lain. Trekking lumayan menanjak sekitar 25 menit, tapi begitu sampai puncak, rasa lelah terbayar lunas. Wajib bawa air minum!',
                    'visit_date'       => 'Agustus 2026',
                    'helpful_count'    => 21,
                    'created_at'       => date('Y-m-d H:i:s', strtotime('-25 days')),
                    'updated_at'       => date('Y-m-d H:i:s', strtotime('-25 days')),
                ],
                [
                    'user_id'          => $userNisa->id,
                    'destination_slug' => 'yogyakarta',
                    'rating'           => 5,
                    'title'            => 'Kuliner Gudeg Basah dan Suasana Malioboro',
                    'body'             => 'Jogja selalu punya tempat istimewa di hati. Biaya hidup sangat ramah di kantong, orang-orangnya ramah, dan Candi Prambanan saat senja sangat megah.',
                    'visit_date'       => 'Juli 2026',
                    'helpful_count'    => 12,
                    'created_at'       => date('Y-m-d H:i:s', strtotime('-30 days')),
                    'updated_at'       => date('Y-m-d H:i:s', strtotime('-30 days')),
                ],
                [
                    'user_id'          => $userDimas->id,
                    'destination_slug' => 'raja-ampat',
                    'rating'           => 5,
                    'title'            => 'Surga Nyata di Bumi, Snorkeling di Cape Kri Tak Tertandingi',
                    'body'             => 'Air lautnya luar biasa jernih. Karang-karang masih sangat sehat dan ikan warna-warni berenang tepat di depan kacamata selam. Benar-benar pengalaman sekali seumur hidup.',
                    'visit_date'       => 'Juni 2026',
                    'helpful_count'    => 35,
                    'created_at'       => date('Y-m-d H:i:s', strtotime('-40 days')),
                    'updated_at'       => date('Y-m-d H:i:s', strtotime('-40 days')),
                ],
            ];

            foreach ($sampleReviews as $rev) {
                $exists = $reviewsTable->where('user_id', $rev['user_id'])
                    ->where('destination_slug', $rev['destination_slug'])
                    ->get()->getRow();
                if (!$exists) {
                    $reviewsTable->insert($rev);
                }
            }
        }
    }
}
