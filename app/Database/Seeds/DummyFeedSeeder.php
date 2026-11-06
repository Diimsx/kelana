<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;

class DummyFeedSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;
        $usersModel = model('CodeIgniter\Shield\Models\UserModel', false, $db);

        // 1. Ensure upload directories exist
        $dirs = [
            WRITEPATH . 'uploads/posts/',
            WRITEPATH . 'uploads/stories/',
            WRITEPATH . 'uploads/avatars/',
        ];
        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }

        // Copy destination photos for posts and stories
        $sourceDir = FCPATH . 'img/destinations/';
        $destMap = [
            'bali.jpg'        => ['post_bali_sunset.jpg', 'story_bali.jpg'],
            'yogyakarta.jpg'  => ['post_jogja_tugu.jpg', 'story_jogja.jpg'],
            'labuan-bajo.jpg' => ['post_labuan_bajo.jpg', 'story_bajo.jpg'],
            'bandung.jpg'     => ['post_bandung_kawah.jpg', 'story_bandung.jpg'],
            'malang.jpg'      => ['post_bromo_sunrise.jpg', 'story_malang.jpg'],
            'lombok.jpg'      => ['post_lombok_rinjani.jpg', 'story_lombok.jpg'],
            'danau-toba.jpg'  => ['post_danau_toba.jpg', 'story_toba.jpg'],
            'raja-ampat.jpg'  => ['post_raja_ampat.jpg', 'story_rajaampat.jpg'],
        ];

        foreach ($destMap as $srcFile => $targets) {
            $srcPath = $sourceDir . $srcFile;
            if (is_file($srcPath)) {
                foreach ($targets as $target) {
                    if (str_starts_with($target, 'post_')) {
                        @copy($srcPath, WRITEPATH . 'uploads/posts/' . $target);
                    } elseif (str_starts_with($target, 'story_')) {
                        @copy($srcPath, WRITEPATH . 'uploads/stories/' . $target);
                    }
                }
            }
        }

        // 2. Dummy Accounts List
        $dummyAccounts = [
            [
                'username'     => 'bayu_travels',
                'email'        => 'bayu@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Bayu Pratama',
                'bio'          => '🏔️ Backpacker & pemburu sunrise nusantara. Sudah 24 provinsi, target 38!',
            ],
            [
                'username'     => 'clarissa_wander',
                'email'        => 'clarissa@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Clarissa Putri',
                'bio'          => '🌊 Beach lover, aesthetic cafes & sunset chaser. Living life one beach at a time.',
            ],
            [
                'username'     => 'fajar_kuliner',
                'email'        => 'fajar@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Fajar Nugroho',
                'bio'          => '🍜 Traveling untuk makan enak! Berkeliling Indonesia demi sepiring kuliner legendaris.',
            ],
            [
                'username'     => 'nadia_heritage',
                'email'        => 'nadia@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Nadia Kusuma',
                'bio'          => '🏛️ Solo traveler & cultural enthusiast. Menyusuri jejak sejarah & candi nusantara.',
            ],
            [
                'username'     => 'rendy_roadtrip',
                'email'        => 'rendy@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Rendy Saputra',
                'bio'          => '🚗 Roadtrip & campervan enthusiast. Menjelajahi jalur Trans Jawa, Bali & Lombok.',
            ],
            [
                'username'     => 'putri_diving',
                'email'        => 'putri.diver@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Putri Wulandari',
                'bio'          => '🤿 Scuba diver & ocean protector. Raja Ampat, Banda Neira & Wakatobi.',
            ],
            [
                'username'     => 'adit_adventures',
                'email'        => 'adit@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Aditya Wijaya',
                'bio'          => '⛺ Outdoor guide & landscape photographer. Rinjani, Semeru & Kerinci.',
            ],
            [
                'username'     => 'siti_familytrip',
                'email'        => 'siti@kelana.test',
                'password'     => 'User12345!',
                'display_name' => 'Siti Rahmawati',
                'bio'          => '👨‍👩‍👧‍👦 Family traveler mama. Berbagi rekomendasi liburan ramah anak & budget hemat.',
            ],
        ];

        $defaultPasswordHash = password_hash('User12345!', PASSWORD_DEFAULT);
        $userIds = [];

        foreach ($dummyAccounts as $acc) {
            $existingInDb = $db->table('users')->where('username', $acc['username'])->get()->getRowArray();
            if (! $existingInDb) {
                $db->table('users')->insert([
                    'username'   => $acc['username'],
                    'active'     => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $userId = $db->insertID();

                $db->table('auth_identities')->insert([
                    'user_id'    => $userId,
                    'type'       => 'email_password',
                    'name'       => null,
                    'secret'     => $acc['email'],
                    'secret2'    => $defaultPasswordHash,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

                $db->table('auth_groups_users')->insert([
                    'user_id'    => $userId,
                    'group'      => 'user',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                $db->table('profiles')->insert([
                    'user_id'              => $userId,
                    'display_name'         => $acc['display_name'],
                    'bio'                  => $acc['bio'],
                    'avatar'               => null,
                    'is_private'           => 0,
                    'must_change_password' => 0,
                    'created_at'           => date('Y-m-d H:i:s'),
                    'updated_at'           => date('Y-m-d H:i:s'),
                ]);

                $userIds[$acc['username']] = $userId;
            } else {
                $userId = (int) $existingInDb['id'];
                $userIds[$acc['username']] = $userId;
                $prof = $db->table('profiles')->where('user_id', $userId)->get()->getRowArray();
                if (! $prof) {
                    $db->table('profiles')->insert([
                        'user_id'              => $userId,
                        'display_name'         => $acc['display_name'],
                        'bio'                  => $acc['bio'],
                        'avatar'               => null,
                        'is_private'           => 0,
                        'must_change_password' => 0,
                        'created_at'           => date('Y-m-d H:i:s'),
                        'updated_at'           => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        // Get main users if they exist
        $dimas = $db->table('users')->where('username', 'dimas')->get()->getRowArray();
        $nisa = $db->table('users')->where('username', 'traveler_nisa')->get()->getRowArray();
        if ($dimas) $userIds['dimas'] = (int) $dimas['id'];
        if ($nisa) $userIds['traveler_nisa'] = (int) $nisa['id'];

        // 3. Setup Mutual Follows
        $followTable = $db->table('follows');
        $allIds = array_values($userIds);
        foreach ($allIds as $fId) {
            foreach ($allIds as $targetId) {
                if ($fId !== $targetId) {
                    $exists = $followTable->where('follower_id', $fId)->where('following_id', $targetId)->countAllResults();
                    if ($exists === 0) {
                        $followTable->insert([
                            'follower_id'  => $fId,
                            'following_id' => $targetId,
                            'status'       => 'accepted',
                            'created_at'   => date('Y-m-d H:i:s', strtotime('-' . rand(1, 30) . ' days')),
                        ]);
                    }
                }
            }
        }

        // 4. Seed Rich Posts
        $postsData = [
            [
                'username' => 'clarissa_wander',
                'caption'  => "Golden hour terbaik di Bali! 🌅 Senja di Tanah Lot kali ini beneran magis banget, langitnya ungu keemasan. Buat kalian yang mau ke sini, saran saya datang jam 16:30 biar dapet spot foto tanpa desak-desakan. Siapa yang kangen suasana Bali?",
                'photo'    => 'post_bali_sunset.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Bali',
                        'start_date'   => date('Y-m-d', strtotime('-5 days')),
                        'end_date'     => date('Y-m-d', strtotime('-2 days')),
                        'budget'       => 3500000,
                        'currency'     => 'IDR',
                        'people_count' => 2,
                    ],
                    'version' => [
                        'summary' => '3 Hari Eksplorasi Senja & Kafe Estetik Seminyak - Canggu - Tanah Lot',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '10:00', 'title' => 'Brunch di Nalu Bowls Seminyak', 'location' => 'Seminyak', 'category' => 'culinary', 'estimated_cost' => 85000],
                        ['day' => 1, 'time' => '16:30', 'title' => 'Sunset Tanah Lot & Pura Batu Bolong', 'location' => 'Tanah Lot', 'category' => 'attraction', 'estimated_cost' => 30000],
                        ['day' => 2, 'time' => '09:00', 'title' => 'Eksplor Tebing Pantai Melasti', 'location' => 'Ungasan', 'category' => 'nature', 'estimated_cost' => 20000],
                        ['day' => 2, 'time' => '17:00', 'title' => 'Tari Kecak Uluwatu Sunset', 'location' => 'Pura Uluwatu', 'category' => 'culture', 'estimated_cost' => 150000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours')),
            ],
            [
                'username' => 'bayu_travels',
                'caption'  => "Puncak Pulau Padar di Labuan Bajo gak pernah gagal bikin merinding! 🦖 Trekking 800 anak tangga di pagi buta jam 05:00 terbayar lunas pas matahari terbit menyinari 3 teluk dengan warna pasir berbeda. Tips: bawa air minum minimal 1 liter dan pakai sepatu trekking yang gripnya mantap!",
                'photo'    => 'post_labuan_bajo.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Labuan Bajo',
                        'start_date'   => date('Y-m-d', strtotime('-10 days')),
                        'end_date'     => date('Y-m-d', strtotime('-7 days')),
                        'budget'       => 6500000,
                        'currency'     => 'IDR',
                        'people_count' => 1,
                    ],
                    'version' => [
                        'summary' => 'Sailing Komodo 3D2N: Padar, Komodo, Pink Beach & Manta Point',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '05:30', 'title' => 'Sunrise Trekking Puncak Pulau Padar', 'location' => 'Pulau Padar', 'category' => 'nature', 'estimated_cost' => 150000],
                        ['day' => 1, 'time' => '11:00', 'title' => 'Santai & Snorkeling di Pink Beach', 'location' => 'Pink Beach', 'category' => 'activity', 'estimated_cost' => 50000],
                        ['day' => 2, 'time' => '08:30', 'title' => 'Melihat Komodo Dragons di Loh Liang', 'location' => 'Pulau Komodo', 'category' => 'nature', 'estimated_cost' => 250000],
                        ['day' => 2, 'time' => '14:00', 'title' => 'Berenang bareng Manta Ray di Manta Point', 'location' => 'Manta Point', 'category' => 'activity', 'estimated_cost' => 0],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-6 hours')),
            ],
            [
                'username' => 'fajar_kuliner',
                'caption'  => "Yogyakarta selalu punya tempat spesial di hati dan lidah ❤️ Pagi-pagi sarapan Gudeg Yu Djum Wijilan, siangnya ngopi di Kopi Klotok Pakem sambil makan pisang goreng anget, malamnya wedangan ronde di Alun-Alun Kidul. Total budget kuliner 2 hari cuma Rp180rb tapi puasnya tak ternilai!",
                'photo'    => 'post_jogja_tugu.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Yogyakarta',
                        'start_date'   => date('Y-m-d', strtotime('-3 days')),
                        'end_date'     => date('Y-m-d', strtotime('-1 days')),
                        'budget'       => 1200000,
                        'currency'     => 'IDR',
                        'people_count' => 2,
                    ],
                    'version' => [
                        'summary' => 'Wisata Kuliner Legendaris & Heritage Yogyakarta 2 Hari',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '08:00', 'title' => 'Gudeg Yu Djum Sentral Wijilan', 'location' => 'Wijilan', 'category' => 'culinary', 'estimated_cost' => 45000],
                        ['day' => 1, 'time' => '13:00', 'title' => 'Kopi Klotok & Lodeh Tempe Pakem', 'location' => 'Kaliurang', 'category' => 'culinary', 'estimated_cost' => 30000],
                        ['day' => 1, 'time' => '19:30', 'title' => 'Kopi Joss Lik Man & Angkringan Tugu', 'location' => 'Dekat Stasiun Tugu', 'category' => 'culinary', 'estimated_cost' => 25000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-12 hours')),
            ],
            [
                'username' => 'adit_adventures',
                'caption'  => "Suhu 6°C di Bromo pagi ini, kabut tipis menyelimuti Kaldera Tengger saat matahari mulai menyingsing 🌋 Sensasi naik jeep 4WD jam 3 pagi, lalu menatap lautan pasir dan kawah aktif Bromo dari Penanjakan 1 beneran bikin takjub. Ciptaan Tuhan memang luar biasa!",
                'photo'    => 'post_bromo_sunrise.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Malang',
                        'start_date'   => date('Y-m-d', strtotime('-7 days')),
                        'end_date'     => date('Y-m-d', strtotime('-5 days')),
                        'budget'       => 2800000,
                        'currency'     => 'IDR',
                        'people_count' => 3,
                    ],
                    'version' => [
                        'summary' => 'Midnight Tour Bromo Sunrise & Wisata Petik Apel Kota Batu',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '03:30', 'title' => 'Jeep 4WD Menuju View Point Penanjakan 1', 'location' => 'Tengger', 'category' => 'activity', 'estimated_cost' => 200000],
                        ['day' => 1, 'time' => '08:00', 'title' => 'Kawah Bromo & Pura Luhur Poten', 'location' => 'Lautan Pasir Bromo', 'category' => 'nature', 'estimated_cost' => 35000],
                        ['day' => 2, 'time' => '10:00', 'title' => 'Petik Apel Manalagi Segar Kebun Batu', 'location' => 'Kota Batu', 'category' => 'agrotourism', 'estimated_cost' => 50000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            ],
            [
                'username' => 'nadia_heritage',
                'caption'  => "Kawah Putih Ciwidey, Bandung Selatan. Danau kawah belerang dengan warna air toska yang selalu berubah sesuai cuaca. Dikelilingi hutan cantigi yang eksotis dan udara sejuk 18 derajat. Cocok banget buat yang butuh healing dari hiruk pikuk kota!",
                'photo'    => 'post_bandung_kawah.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Bandung',
                        'start_date'   => date('Y-m-d', strtotime('-14 days')),
                        'end_date'     => date('Y-m-d', strtotime('-12 days')),
                        'budget'       => 1800000,
                        'currency'     => 'IDR',
                        'people_count' => 2,
                    ],
                    'version' => [
                        'summary' => 'Healing Sejuk 2 Hari Ciwidey & Lembang Bandung',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '09:00', 'title' => 'Kawah Putih Ciwidey & Dermaga Ponton', 'location' => 'Ciwidey', 'category' => 'nature', 'estimated_cost' => 55000],
                        ['day' => 1, 'time' => '14:00', 'title' => 'Kebun Teh Rancabali & Glamping Lakeside', 'location' => 'Rancabali', 'category' => 'nature', 'estimated_cost' => 30000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            ],
            [
                'username' => 'putri_diving',
                'caption'  => "Kepulauan Wayag, Raja Ampat — gugusan pulau karst ikonik yang jadi mahkota Papua Barat Daya 🏝️ Airnya sejernih kristal, terumbu karang warna-warni masih 100% sehat. Setiap kali menyelam di sini, selalu bersyukur Indonesia punya kekayaan alam seindah ini. Jangan lupa bawa reef-safe sunscreen ya teman-teman!",
                'photo'    => 'post_raja_ampat.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Raja Ampat',
                        'start_date'   => date('Y-m-d', strtotime('-20 days')),
                        'end_date'     => date('Y-m-d', strtotime('-15 days')),
                        'budget'       => 12000000,
                        'currency'     => 'IDR',
                        'people_count' => 2,
                    ],
                    'version' => [
                        'summary' => 'Ekspedisi Bahari Raja Ampat: Wayag, Piaynemo & Arborek 5 Hari',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '08:00', 'title' => 'Trekking Puncak Wayag 1', 'location' => 'Wayag', 'category' => 'nature', 'estimated_cost' => 250000],
                        ['day' => 2, 'time' => '10:00', 'title' => 'Diving Bersama Manta di Manta Sandy', 'location' => 'Arborek', 'category' => 'activity', 'estimated_cost' => 600000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
            ],
            [
                'username' => 'rendy_roadtrip',
                'caption'  => "Roadtrip keliling Pulau Lombok dari Pantai Kuta Mandalika, Bukit Merese, sampai menyeberang ke Gili Air 🚗 Aspal mulus sepanjang jalur bypass, pemandangan bukit dan pantai di kiri kanan jalan bikin betah nyetir. Rekomendasi banget sewa mobil lepas kunci kalau liburan ke Lombok!",
                'photo'    => 'post_lombok_rinjani.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Lombok',
                        'start_date'   => date('Y-m-d', strtotime('-25 days')),
                        'end_date'     => date('Y-m-d', strtotime('-21 days')),
                        'budget'       => 4200000,
                        'currency'     => 'IDR',
                        'people_count' => 3,
                    ],
                    'version' => [
                        'summary' => 'Roadtrip 4 Hari Eksplorasi Mandalika, Sembalun & Gili Trawangan',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '14:00', 'title' => 'Sirkuit Mandalika & Pantai Kuta', 'location' => 'Kuta Mandalika', 'category' => 'attraction', 'estimated_cost' => 20000],
                        ['day' => 1, 'time' => '17:00', 'title' => 'Sunset di Bukit Merese', 'location' => 'Merese', 'category' => 'nature', 'estimated_cost' => 10000],
                        ['day' => 2, 'time' => '10:00', 'title' => 'Trekking Ringan Desa Sembalun Rinjani', 'location' => 'Sembalun', 'category' => 'nature', 'estimated_cost' => 25000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
            ],
            [
                'username' => 'siti_familytrip',
                'caption'  => "Danau Toba dan Pulau Samosir, Sumatera Utara. Danau vulkanik terbesar di dunia! Kami menginap di cottage pinggir danau di Tuk Tuk, anak-anak seneng banget berenang air tawar sambil melihat tebing hijau. Pagi harinya belajar tarian Tor Tor di Desa Wisata Tomok. Liburan edukatif yang sangat berkesan!",
                'photo'    => 'post_danau_toba.jpg',
                'snapshot' => [
                    'trip' => [
                        'destination'  => 'Danau Toba',
                        'start_date'   => date('Y-m-d', strtotime('-30 days')),
                        'end_date'     => date('Y-m-d', strtotime('-27 days')),
                        'budget'       => 5000000,
                        'currency'     => 'IDR',
                        'people_count' => 4,
                    ],
                    'version' => [
                        'summary' => 'Family Holiday 3 Hari Danau Toba & Pulau Samosir',
                    ],
                    'itinerary' => [
                        ['day' => 1, 'time' => '11:00', 'title' => 'Menyeberang Kapal Ferry Parapat ke Samosir', 'location' => 'Danau Toba', 'category' => 'transport', 'estimated_cost' => 60000],
                        ['day' => 1, 'time' => '14:30', 'title' => 'Makam Raja Sidabutar & Belajar Tor Tor', 'location' => 'Desa Tomok', 'category' => 'culture', 'estimated_cost' => 20000],
                    ],
                ],
                'created_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
            ],
        ];

        $postTable = $db->table('posts');
        $likeTable = $db->table('likes');
        $commentTable = $db->table('comments');

        $createdPostIds = [];
        foreach ($postsData as $pData) {
            $uId = $userIds[$pData['username']] ?? null;
            if (! $uId) continue;

            $postExists = $postTable->where('user_id', $uId)->where('caption', $pData['caption'])->get()->getRowArray();
            if (! $postExists) {
                $postTable->insert([
                    'user_id'       => $uId,
                    'caption'       => $pData['caption'],
                    'photo'         => $pData['photo'],
                    'trip_snapshot' => json_encode($pData['snapshot']),
                    'hide_budget'   => 0,
                    'hide_dates'    => 0,
                    'created_at'    => $pData['created_at'],
                    'updated_at'    => $pData['created_at'],
                ]);
                $createdPostIds[] = $db->insertID();
            } else {
                $createdPostIds[] = $postExists['id'];
            }
        }

        // 5. Seed Interactions (Likes & Comments)
        $sampleComments = [
            'Keren banget fotonya kak! Jadi pengen langsung liburan kesana 😍',
            'Budgetnya sangat terjangkau untuk pengalaman sekeren ini!',
            'Boleh tanya kak, sewa transportasinya rekomendasi pakai apa ya disana?',
            'Sunsetnya juara banget! Golden hour memang waktu terbaik.',
            'Wah makasih banyak tipsnya kak, langsung aku simpan itinerary-nya buat bulan depan 🙌',
            'Luar biasa indahnya Indonesia. Jangan lupa jaga kebersihan alam ya teman-teman!',
            'Spot wajib banget ini kalau ke sana, jangan sampai kelewatan!',
        ];

        foreach ($createdPostIds as $postId) {
            // Add 3-6 likes per post from other dummy users
            $shuffledUsers = $allIds;
            shuffle($shuffledUsers);
            $likeCount = rand(3, min(6, count($shuffledUsers)));

            for ($i = 0; $i < $likeCount; $i++) {
                $likerId = $shuffledUsers[$i];
                $alreadyLiked = $likeTable->where('post_id', $postId)->where('user_id', $likerId)->countAllResults();
                if ($alreadyLiked === 0) {
                    $likeTable->insert([
                        'post_id'    => $postId,
                        'user_id'    => $likerId,
                        'created_at' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 100) . ' hours')),
                    ]);
                }
            }

            // Add 1-3 comments per post
            $commentCount = rand(1, 3);
            for ($j = 0; $j < $commentCount; $j++) {
                $commenterId = $shuffledUsers[$j];
                $commentText = $sampleComments[array_rand($sampleComments)];
                $commentTable->insert([
                    'post_id'    => $postId,
                    'user_id'    => $commenterId,
                    'body'       => $commentText,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 48) . ' hours')),
                    'updated_at' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 48) . ' hours')),
                ]);
            }
        }

        // 6. Seed Active Stories (Within 24 Hours)
        $storyTable = $db->table('stories');
        $storiesData = [
            ['username' => 'clarissa_wander', 'photo' => 'story_bali.jpg', 'caption' => 'Morning vibes di Canggu 🌴'],
            ['username' => 'bayu_travels', 'photo' => 'story_bajo.jpg', 'caption' => 'Padar island never fails! 🦎'],
            ['username' => 'fajar_kuliner', 'photo' => 'story_jogja.jpg', 'caption' => 'Kopi klotok time! ☕'],
            ['username' => 'adit_adventures', 'photo' => 'story_malang.jpg', 'caption' => 'Dingin tapi magis di Bromo ❄️'],
            ['username' => 'putri_diving', 'photo' => 'story_rajaampat.jpg', 'caption' => 'Wayag dari atas tebing 🌊'],
            ['username' => 'nadia_heritage', 'photo' => 'story_bandung.jpg', 'caption' => 'Sejuknya Ciwidey pagi ini 🍃'],
        ];

        foreach ($storiesData as $sData) {
            $uId = $userIds[$sData['username']] ?? null;
            if ($uId) {
                $storyExists = $storyTable->where('user_id', $uId)->where('photo', $sData['photo'])->countAllResults();
                if ($storyExists === 0) {
                    $storyTable->insert([
                        'user_id'    => $uId,
                        'photo'      => $sData['photo'],
                        'caption'    => $sData['caption'],
                        'created_at' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 18) . ' hours')),
                    ]);
                }
            }
        }
    }
}
