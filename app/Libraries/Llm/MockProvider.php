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

        $peopleCount = 1;
        if (preg_match('/Jumlah Orang:\s*(\d+)/', $prompt, $pplMatch)) {
            $peopleCount = max(1, (int) $pplMatch[1]);
        }

        $budgetLimit = 0;
        if (preg_match('/Total Anggaran:\s*[A-Z]+\s*([\d\.]+)/', $prompt, $budgetMatch)) {
            $budgetLimit = (int) str_replace('.', '', $budgetMatch[1]);
        }
        $skipLodging = stripos($prompt, 'Tanpa penginapan') !== false;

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
        } elseif (strpos($destLower, 'bali') !== false || strpos($destLower, 'ubud') !== false || strpos($destLower, 'kuta') !== false || strpos($destLower, 'sanur') !== false) {
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => 'Sarapan di Warung Mak Beng Sanur', 'category' => 'food', 'loc' => 'Pantai Sanur, Jl. Hang Tuah No. 45, Denpasar Selatan, Bali', 'cost' => 55000, 'notes' => 'Menu: Sup kepala ikan laut kuah kuning pedas gurih, ikan laut goreng tepung renyah, sambal terasi bejek & es jeruk nipis.'],
                    ['time' => '10:00', 'title' => 'Kunjungan & Ritual Melukat di Pura Tirta Empul', 'category' => 'attraction', 'loc' => 'Jl. Tirta, Manukaya, Tampaksiring, Kabupaten Gianyar, Bali', 'cost' => 50000, 'notes' => 'Mengenakan kain sarung tradisional, mengikuti ritual penyucian diri di pancuran mata air suci kuno peninggalan abad ke-10.'],
                    ['time' => '12:45', 'title' => 'Makan Siang di Nasi Ayam Kedewatan Ibu Mangku Ubud', 'category' => 'food', 'loc' => 'Jl. Raya Kedewatan No. 18, Kedewatan, Kecamatan Ubud, Gianyar, Bali', 'cost' => 45000, 'notes' => 'Menu: Nasi campur ayam suwir bumbu betutu pedas, sate lilit ikan tenggiri, sayur urap lawar kacang panjang & es teh leci.'],
                    ['time' => '15:00', 'title' => 'Jelajah Teras Sawah Hijau Tegalalang & Aloha Swing', 'category' => 'activity', 'loc' => 'Jl. Raya Tegallalang, Tegallalang, Kabupaten Gianyar, Bali', 'cost' => 60000, 'notes' => 'Menyusuri jalan setapak pematang sawah terasering berundak, menikmati udara sejuk pedesaan, dan sesi foto ayunan berlatar lembah.'],
                    ['time' => '18:30', 'title' => 'Makan Malam Seafood Bakar Jimbaran di Menega Cafe', 'category' => 'food', 'loc' => 'Pantai Muaya, Jl. Four Seasons Resort, Jimbaran, Kuta Selatan, Badung, Bali', 'cost' => 125000, 'notes' => 'Menu: Udang windu bakar saus madu, ikan kerapu bakar arang, kerang saus tiram, sambal matah Bali & air kelapa muda batok.'],
                ],
                2 => [
                    ['time' => '08:30', 'title' => 'Sarapan Sehat di Crumb & Coaster Kuta', 'category' => 'food', 'loc' => 'Jl. Benesari No. 2E, Kuta, Kabupaten Badung, Bali', 'cost' => 65000, 'notes' => 'Menu: Smoothie bowl buah naga tropis dengan topping chia seeds, granola panggang, roti panggang alpukat & kopi latte.'],
                    ['time' => '10:30', 'title' => 'Wisata Tebing Karang & Pantai Pasir Putih Melasti', 'category' => 'attraction', 'loc' => 'Jl. Melasti, Ungasan, Kuta Selatan, Kabupaten Badung, Bali', 'cost' => 40000, 'notes' => 'Melintasi jalan tebing kapur terbelah yang megah, berenang di air laut toska berombak tenang, dan relaksasi di tepi pantai.'],
                    ['time' => '13:00', 'title' => 'Makan Siang di Warung Nasi Pedas Ibu Andika', 'category' => 'food', 'loc' => 'Jl. Blambangan No. 55, Kuta, Kabupaten Badung, Bali', 'cost' => 40000, 'notes' => 'Menu: Nasi campur pilihan mandiri dengan sambal setan pedas nampol, usus goreng krispi, kulit ayam renyah & tumis tempe manis.'],
                    ['time' => '16:30', 'title' => 'Sunset & Pertunjukan Tari Kecak di Tebing Uluwatu', 'category' => 'attraction', 'loc' => 'Pura Luhur Uluwatu, Pecatu, Kuta Selatan, Kabupaten Badung, Bali', 'cost' => 150000, 'notes' => 'Menyaksikan pertunjukan magis drama tari Kecak kolosal berlatar senja matahari tenggelam di cakrawala Samudra Hindia.'],
                    ['time' => '19:30', 'title' => 'Nongkrong Santai di Single Fin Sunset Bar', 'category' => 'food', 'loc' => 'Pantai Suluban, Jl. Mamo, Pecatu, Kuta Selatan, Badung, Bali', 'cost' => 75000, 'notes' => 'Menu: Pizza tipis panggang kayu bakar, nachos keju mozarella meleleh, mocktail mojito markisa segar & alunan musik akustik.'],
                ],
            ];
        } elseif (strpos($destLower, 'bandung') !== false || strpos($destLower, 'lembang') !== false) {
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => 'Sarapan Roti Bakar & Kopi di Kopi Toko Djawa', 'category' => 'food', 'loc' => 'Jl. Braga No. 81, Braga, Sumur Bandung, Kota Bandung', 'cost' => 35000, 'notes' => 'Menu: Roti panggang kaya butter gurih, donat gula aren klasik & es kopi toko djawa susu kental manis.'],
                    ['time' => '10:00', 'title' => 'Eksplorasi Sejuk Kawah Putih Ciwidey', 'category' => 'attraction', 'loc' => 'Jl. Raya Ciwidey Patengan KM 11, Lebakmuncang, Pasirjambu, Bandung', 'cost' => 75000, 'notes' => 'Menikmati keajaiban danau kawah vulkanik belerang berwarna putih kehijauan di ketinggian 2.430 mdpl.'],
                    ['time' => '13:00', 'title' => 'Makan Siang Nasi Timbel Komplit di Warung Bu Eha', 'category' => 'food', 'loc' => 'Pasar Cihapit, Jl. Cihapit No. 8A, Bandung Wetan, Bandung', 'cost' => 45000, 'notes' => 'Menu: Nasi timbel daun pisang, ayam goreng lengkuas basah, perkedel kentang, lalapan segar & sambal dadak terasi.'],
                    ['time' => '15:30', 'title' => 'Wisata Estetik & Arsitektur di NuArt Sculpture Park', 'category' => 'attraction', 'loc' => 'Jl. Setra Duta Raya No. L6, Ciwaruga, Parongpong, Bandung Barat', 'cost' => 50000, 'notes' => 'Menjelajahi galeri karya maestro Nyoman Nuarta, instalasi GWK skala miniatur, dan taman rindang terbuka.'],
                    ['time' => '19:00', 'title' => 'Makan Malam Kuliner Iga Bakar Si Jangkung', 'category' => 'food', 'loc' => 'Jl. Cipaganti No. 75G, Pasteur, Sukajadi, Kota Bandung', 'cost' => 60000, 'notes' => 'Menu: Iga bakar kambing/sapi empuk disajikan panas dalam cobek tanah liat bumbu kecap pedas irisan tomat.'],
                ],
            ];
        } elseif (strpos($destLower, 'jakarta') !== false) {
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => 'Sarapan Bubur Cikini H.R. Suleman', 'category' => 'food', 'loc' => 'Jl. Cisadane No. 121, Cikini, Menteng, Jakarta Pusat', 'cost' => 35000, 'notes' => 'Menu: Bubur ayam aroma minyak wijen khas dengan kuning telur ayam kampung mentah terbenam panas.'],
                    ['time' => '09:30', 'title' => 'Kunjungan Cagar Budaya Monas & Museum Nasional', 'category' => 'attraction', 'loc' => 'Kawasan Medan Merdeka Barat No. 12, Gambir, Jakarta Pusat', 'cost' => 25000, 'notes' => 'Menyusuri pelataran Monumen Nasional (Monas), pameran sejarah kemerdekaan RI, dan arca Museum Gajah.'],
                    ['time' => '12:30', 'title' => 'Makan Siang Nasi Padang Garuda Sabang', 'category' => 'food', 'loc' => 'Jl. H. Agus Salim No. 59, Menteng, Jakarta Pusat', 'cost' => 70000, 'notes' => 'Menu: Ayam pop gurih sambal merah asam manis, rendang daging sapi empuk legit & jus alpukat kental.'],
                    ['time' => '15:00', 'title' => 'Jelajah Heritage Kawasan Kota Tua & Museum Fatahillah', 'category' => 'attraction', 'loc' => 'Jl. Taman Fatahillah No. 1, Pinangsia, Taman Sari, Jakarta Barat', 'cost' => 15000, 'notes' => 'Bersepeda ontel warna-warni di pelataran Fatahillah, melihat ruang pengadilan era VOC, dan santai sore.'],
                    ['time' => '18:30', 'title' => 'Makan Malam Seafood & Senja di Pantai Pasir Putih PIK 2', 'category' => 'food', 'loc' => 'Jl. Pantai Indah Kapuk, Kamal Muara, Penjaringan, Jakarta Utara', 'cost' => 110000, 'notes' => 'Menu: Cumi bakar bumbu madu, kepiting saus padang, kelapa muda batok sambil menikmati semilir angin laut.'],
                ],
            ];
        } else {
            // Curated authentic Indonesian itinerary dynamically mapped to the requested destination
            $pool = [
                1 => [
                    ['time' => '08:00', 'title' => "Sarapan Kuliner Tradisional Legendaris di Pusat {$destination}", 'category' => 'food', 'loc' => "Jl. Sudirman No. 15, Sentra Kuliner Pagi, {$destination}", 'cost' => 35000, 'notes' => "Menu: Sarapan sarat rempah khas {$destination}, sajian hangat teh melati lokal & kudapan tradisional."],
                    ['time' => '10:00', 'title' => "Eksplorasi Ikon Sejarah & Lanskap Kota {$destination}", 'category' => 'attraction', 'loc' => "Kawasan Alun-Alun & Cagar Budaya Utama, {$destination}", 'cost' => 25000, 'notes' => "Menelusuri sejarah lokal, keunikan arsitektur daerah {$destination}, serta spot foto cagar budaya terawat."],
                    ['time' => '12:45', 'title' => "Makan Siang Rumah Makan Khas Autentik {$destination}", 'category' => 'food', 'loc' => "Jl. Pemuda No. 45, Sentra Kuliner Tradisional, {$destination}", 'cost' => 55000, 'notes' => "Menu: Lauk utama bumbu rempah warisan leluhur {$destination}, lalapan segar, sambal ulek dadak & es kelapa muda."],
                    ['time' => '15:15', 'title' => "Wisata Alam & Ruang Terbuka Hijau Rekreasi {$destination}", 'category' => 'activity', 'loc' => "Taman Wisata Alam & Rekreasi Terpadu, {$destination}", 'cost' => 30000, 'notes' => "Berjalan santai di jalur pedestrian asri, menikmati udara segar dan keindahan panorama sekitar {$destination}."],
                    ['time' => '18:45', 'title' => "Makan Malam & Ngopi Santai di Kafe Nuansa Senja {$destination}", 'category' => 'food', 'loc' => "Jl. Merdeka No. 88, Kawasan Heritage, {$destination}", 'cost' => 50000, 'notes' => "Menu: Sajian makan malam favorit lokal {$destination}, camilan pisang bakar keju aren & seduhan kopi khas nusantara."],
                ],
                2 => [
                    ['time' => '08:30', 'title' => "Sarapan Pagi Menu Favorit Warga Lokal {$destination}", 'category' => 'food', 'loc' => "Jl. Kartini No. 22, {$destination}", 'cost' => 30000, 'notes' => "Menu: Hidangan sarapan kuah rempah gurih hangat komplit dengan telur rebus dan kerupuk renyah."],
                    ['time' => '10:30', 'title' => "Kunjungan Destinasi Wisata Unggulan & Edukasi {$destination}", 'category' => 'attraction', 'loc' => "Kompleks Wisata Unggulan Daerah, {$destination}", 'cost' => 35000, 'notes' => "Mengenal kekayaan hayati, kerajinan lokal, dan atraksi budaya khas {$destination}."],
                    ['time' => '13:00', 'title' => "Makan Siang Masakan Nusantara & Ikan Bakar {$destination}", 'category' => 'food', 'loc' => "Jl. Diponegoro No. 10, {$destination}", 'cost' => 60000, 'notes' => "Menu: Ikan bakar bumbu rica/kecap pedas, cah kangkung terasi segar & jus buah musiman."],
                    ['time' => '15:30', 'title' => "Belanja Oleh-oleh & Kerajinan Tangan Khas {$destination}", 'category' => 'shopping', 'loc' => "Sentra Kerajinan & Pusat Oleh-Oleh Utama, {$destination}", 'cost' => 50000, 'notes' => "Berbelanja cinderamata batik/tenun lokal, makanan ringan khas olahan {$destination} langsung dari perajin."],
                    ['time' => '19:00', 'title' => "Makan Malam Penutup & Menikmati Suasana Malam {$destination}", 'category' => 'food', 'loc' => "Kawasan Kuliner Malam, Jl. Veteran, {$destination}", 'cost' => 45000, 'notes' => "Menu: Bakmi godhog / nasi goreng arang khas daerah, sate bumbu kacang & wedang jahe hangat."],
                ],
            ];
        }

        $itinerary = [];
        for ($d = 1; $d <= $days; $d++) {
            $dayActs = $pool[$d] ?? $pool[1];
            foreach ($dayActs as $act) {
                $scaledCost = (int) $act['cost'] * max(1, (int) ceil($peopleCount * 0.8));
                $itinerary[] = [
                    'day'            => $d,
                    'time'           => $act['time'],
                    'title'          => $act['title'],
                    'location'       => $act['loc'],
                    'category'       => $act['category'],
                    'estimated_cost' => $scaledCost,
                    'notes'          => $act['notes'],
                ];
            }

            // Include realistic accommodation entry for stay nights (days 1..$days-1)
            if (! $skipLodging && $d < $days) {
                $minNightly = \Config\Destinations::getMinLodgingPerNight($destination);
                $lodgingShare = $budgetLimit > 0 ? (int) round(($budgetLimit * 0.32) / max(1, $days - 1)) : $minNightly;
                $nightlyRate = max($minNightly, min($lodgingShare, $minNightly * 2));
                $itinerary[] = [
                    'day'            => $d,
                    'time'           => '20:30',
                    'title'          => "Check-in & Istirahat Penginapan Strategis di {$destination}",
                    'location'       => "Kawasan Pusat Wisata, {$destination}",
                    'category'       => 'lodging',
                    'estimated_cost' => $nightlyRate,
                    'notes'          => "Alokasi penginapan Malam #{$d}. Anda dapat memilih atau mengganti hotel terverifikasi di tab Hotel & Penginapan.",
                ];
            }
        }

        // Check total cost against entered budget; balance gently or generate explicit over-budget worst case
        $totalEstimated = array_sum(array_column($itinerary, 'estimated_cost'));
        $minDestTotal = \Config\Destinations::getMinTripBudget($destination, $days, $peopleCount);
        $isBelowMinBudget = $budgetLimit > 0 && $budgetLimit < $minDestTotal;

        if ($budgetLimit > 0 && $totalEstimated > $budgetLimit && ! $isBelowMinBudget) {
            $calc = new \App\Libraries\SpendingCalculator();
            $balanced = $calc->autoBalanceItinerary($itinerary, $budgetLimit);
            $itinerary = $balanced['items'];
            $totalEstimated = $balanced['after_total'];
        }

        $worstCases = [
            [
                'scenario'    => 'Cuaca ekstrem / hujan lebat di area wisata luar ruangan',
                'impact'      => 'Aktivitas eksplorasi luar ruangan, jalan santai, atau tur luar ruang terganggu',
                'backup_plan' => "Beralih ke wisata museum lokal, galeri seni dalam ruangan, atau kafe estetik terdekat di {$destination}",
            ],
            [
                'scenario'    => 'Kemacetan parah di jalur utama transportasi saat jam sibuk sore hari',
                'impact'      => 'Waktu tempuh molor dan berpotensi terlambat menuju agenda berikutnya',
                'backup_plan' => "Gunakan rute alternatif atau singgah istirahat di sentra kuliner terdekat sambil menunggu jam sibuk mereda di {$destination}",
            ],
            [
                'scenario'    => 'Rumah makan atau destinasi tujuan kehabisan stok / tiket masuk',
                'impact'      => 'Tidak dapat menikmati agenda kuliner atau aktivitas utama yang dijadwalkan',
                'backup_plan' => "Kunjungi opsi kuliner autentik alternatif berjarak dekat dengan rating ulasan tertinggi di sekitar {$destination}",
            ],
        ];

        if ($budgetLimit > 0 && ($totalEstimated > $budgetLimit || $isBelowMinBudget)) {
            $overAmount = max(0, $totalEstimated - $budgetLimit);
            $minDiff = max(0, $minDestTotal - $budgetLimit);
            $worstCases[] = [
                'scenario'    => "Kelebihan Budget (Over-Budget): Estimasi biaya melampaui anggaran Rp " . number_format($budgetLimit, 0, ',', '.'),
                'impact'      => $overAmount > 0
                    ? "Total estimasi Rp " . number_format($totalEstimated, 0, ',', '.') . " melebihi anggaran sebesar Rp " . number_format($overAmount, 0, ',', '.') . " termasuk biaya penginapan."
                    : "Anggaran di bawah minimal standar {$destination} (kekurangan Rp " . number_format($minDiff, 0, ',', '.') . ") sehingga rentan over-budget di lokasi.",
                'backup_plan' => "Turunkan kelas penginapan ke homestay hemat, pangkas belanja oleh-oleh berbayar, atau klik 'Atasi Kelebihan Budget' di tab Spending untuk penyesuaian otomatis.",
            ];
        } else {
            $worstCases[] = [
                'scenario'    => 'Kenaikan harga musiman tiket wisata atau tarif penginapan mendadak',
                'impact'      => 'Total pengeluaran lapangan berpotensi membengkak 15-25% di atas estimasi awal',
                'backup_plan' => "Aktifkan mode hemat dengan mengganti aktivitas berbayar ke ruang terbuka publik gratis dan pilih penginapan promo di tab Hotel & Penginapan.",
            ];
        }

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
