<?php

namespace App\Libraries\Llm;

class PromptBuilder
{
    /**
     * Build the generation prompt for travel itinerary.
     *
     * @param array $trip
     * @return string
     */
    public function buildGeneratePrompt(array $trip): string
    {
        $destination = htmlspecialchars(trim((string) ($trip['destination'] ?? 'Indonesia')), ENT_QUOTES, 'UTF-8');
        $startDate = $trip['start_date'] ?? date('Y-m-d');
        $endDate = $trip['end_date'] ?? date('Y-m-d');
        $days = (int) ($trip['duration_days'] ?? 1);
        if ($days < 1) $days = 1;
        if ($days > 7) $days = 7;

        $budgetRaw = (int) ($trip['budget'] ?? 1000000);
        $budget = number_format($budgetRaw, 0, ',', '.');
        $currency = htmlspecialchars(trim((string) ($trip['currency'] ?? 'IDR')), ENT_QUOTES, 'UTF-8');
        $peopleCount = (int) ($trip['people_count'] ?? 1);
        $nights = max(0, $days - 1);
        $minDailyDest = \Config\Destinations::getMinBudgetPerDay($destination);
        $minTripBudget = number_format($minDailyDest * $days * max(1, $peopleCount), 0, ',', '.');

        $filters = is_array($trip['filters'] ?? null) ? $trip['filters'] : (json_decode($trip['filters'] ?? '{}', true) ?: []);
        $style = ! empty($filters['style']) ? implode(', ', (array) $filters['style']) : 'Santai & Menikmati Tempat';
        $pace = ! empty($filters['pace']) ? $filters['pace'] : 'Sedang';
        $dietary = ! empty($filters['dietary']) ? implode(', ', (array) $filters['dietary']) : 'Tidak ada pembatasan khusus';
        $lodgingPref = ! empty($filters['include_lodging']) && $filters['include_lodging'] === 'no'
            ? 'Tanpa penginapan (pulang-pergi / menginap di rumah kerabat)'
            : ($nights > 0 ? "Termasuk penginapan ({$nights} malam)" : 'Pulang-pergi (0 malam)');
        $notes = ! empty($trip['notes']) ? htmlspecialchars(trim((string) $trip['notes']), ENT_QUOTES, 'UTF-8') : '-';

        return <<<PROMPT
Anda adalah asisten perencana perjalanan liburan profesional bernama KELANA.
Tugas Anda adalah menyusun rencana liburan lengkap, realistis, dan ramah kantong untuk pengguna berdasarkan data berikut:

--- DATA PERJALANAN ---
Destinasi: {$destination}
Periode: {$startDate} s/d {$endDate} ({$days} hari)
Jumlah Orang: {$peopleCount} orang
Total Anggaran: {$currency} {$budget}
Minimal Budget Rekomendasi Destinasi: {$currency} {$minTripBudget}
Kebutuhan Penginapan: {$lodgingPref}
Gaya Liburan: {$style}
Ritme Perjalanan (Pace): {$pace}
Preferensi Kuliner / Makanan: {$dietary}
Catatan Tambahan Pengguna: {$notes}
--- AKHIR DATA PERJALANAN ---

PANDUAN PENYUSUNAN (SANGAT PENTING - WAJIB PATUH):
1. Susun jadwal harian secara rinci dan kronologis dari hari 1 sampai hari ke-{$days}.
2. Waktu kegiatan harus berurutan dengan format HH:MM (contoh: 08:30, 12:00, 18:45).
3. Kategori kegiatan HANYA boleh salah satu dari: "food", "transport", "attraction", "lodging", "activity", "shopping", "other".
4. PANDUAN KULINER (FOOD):
   - DILARANG KERAS menggunakan judul generik seperti "Sarapan lokal" atau "Makan siang santai".
   - WAJIB menyebutkan nama rumah makan/warung/kafe/restoran spesifik yang nyata dan terkenal (misal: "Sarapan di Warung Mak Beng Sanur", "Makan Siang Nasi Ayam Kedewatan Ibu Mangku", "Kopi Klotok & Pisang Goreng Pakem").
   - Pada kolom "notes", WAJIB sebutkan rekomendasi menu makanan dan minuman apa yang harus dipesan (misal: "Wajib coba: Sup Ikan Laut kuah kuning pedas + Sambal terasi + Es Jeruk Nipis segar").
5. PANDUAN WISATA & ATRAKSI (ATTRACTION & ACTIVITY):
   - DILARANG KERAS menggunakan judul generik seperti "Eksplorasi objek wisata ikonik" atau "Wisata budaya".
   - WAJIB menuliskan nama objek wisata nyata yang spesifik dan detail apa yang dilakukan di sana (misal: "Kunjungan ke Pura Tirta Empul Tampaksiring - Melukat ritual penyucian diri di mata air kuno & jelajah pelataran pura", "Sunrise & Lautan Pasir Gunung Bromo dari Bukit Kingkong", "Eksplorasi Hutan Kota & Danau Kenanga UI").
6. PANDUAN TITIK LOKASI GOOGLE MAPS (SANGAT PENTING - WAJIB PATUH):
   - Kolom "location" HARUS menuliskan nama tempat spesifik lengkap dengan nama jalan, area/patokan, dan nama kota agar pin Google Maps akurat (misal: "Jl. Margonda Raya No. 12, Pondok Cina, Beji, Depok", "Jl. Pasir Putih No. 40, Sawangan, Depok", "Pantai Sanur, Jl. Hang Tuah No. 45, Denpasar Selatan, Bali").
   - DILARANG KERAS hanya menuliskan nama kota saja (seperti hanya "Depok" atau hanya "Bali") atau nama umum (seperti hanya "Restoran" atau "Taman"). Harus titik nyata (POI) yang bisa ditemukan di Google Maps.
7. PENENTUAN DESTINASI:
   - Jika pada Catatan Tambahan Pengguna terdapat permintaan kota tujuan tertentu (misal pengguna ingin pergi ke Depok, Solo, dsb), WAJIB prioritaskan kota tersebut sebagai destinasi utama dan cantumkan nama kota tersebut pada field "destination" di JSON.
8. PANDUAN SMART PACKING:
   - DILARANG menggunakan kata umum seperti "Baju" atau "Obat".
   - WAJIB menulis nama barang spesifik dengan estimasi jumlah atau spesifikasi (misal: "Kaus katun tipis / dry-fit (4 pcs)", "Kemeja linen santai (2 pcs)", "Kacamata hitam UV400 & topi rimba", "Sunscreen SPF 50+ reef-safe 100ml", "Obat tetes mata, Antimo, & Tolak Angin", "Dry bag 10L tahan air").
9. ATURAN KETAT ANGGARAN & PENGINAPAN:
   - Setiap kegiatan harus memiliki estimasi biaya numerik (integer, tanpa titik/koma simbol mata uang) dalam {$currency} untuk {$peopleCount} orang.
   - Total penjumlahan "estimated_cost" seluruh aktivitas DAN penginapan ("lodging") WAJIB <= {$budgetRaw}. Jika membutuhkan penginapan ({$nights} malam), alokasikan sekitar 30-35% anggaran untuk item kategori "lodging" yang realistis.
   - Jika anggaran user sangat ketat di bawah minimal destinasi ({$minTripBudget}), prioritaskan destinasi gratis/hemat dan WAJIB cantumkan skenario worst case khusus kelebihan budget!
10. Sediakan minimal 3 skenario worst case (termasuk cuaca buruk, macet/tutup, DAN minimal 1 skenario "Kelebihan Budget / Kenaikan Harga Mendadak") beserta solusi alternatif penghematan konkret di "backup_plan".
11. Jawab HANYA dalam format JSON murni tanpa markdown pembungkus (tanpa ```json) sesuai skema berikut:

{
  "destination": "Nama Kota/Destinasi Utama (misal: Depok, Bali, Yogyakarta)",
  "summary": "Ringkasan liburan maksimal 500 karakter dalam Bahasa Indonesia",
  "itinerary": [
    {
      "day": 1,
      "time": "08:00",
      "title": "Sarapan di [Nama Tempat Makan Spesifik]",
      "location": "[Nama Tempat Spesifik], [Nama Jalan / Patokan], [Kota] (Lengkap untuk titik maps)",
      "category": "food",
      "estimated_cost": 50000,
      "notes": "Menu rekomendasi: [Nama Makanan] & [Nama Minuman]"
    }
  ],
  "worst_cases": [
    {
      "scenario": "Hujan deras atau ombak tinggi",
      "impact": "Aktivitas snorkeling/outdoor tidak aman",
      "backup_plan": "Beralih ke kunjungan [Nama Tempat Alternatif Indoor] di [Kawasan]"
    }
  ],
  "packing": [
    {
      "category": "Pakaian / Kesehatan / Elektronik / Dokumen / Perlengkapan",
      "item_name": "Nama barang spesifik dan jumlah (contoh: Kaus katun breathable 3 pcs)"
    }
  ]
}
PROMPT;
    }

    /**
     * Build the prompt for LLM revision.
     *
     * @param array  $currentTripData
     * @param string $revisionInstruction
     * @return string
     */
    public function buildRevisionPrompt(array $currentTripData, string $revisionInstruction): string
    {
        $currentJson = json_encode($currentTripData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $cleanInstruction = htmlspecialchars(trim($revisionInstruction), ENT_QUOTES, 'UTF-8');

        return <<<PROMPT
Anda adalah asisten perencana liburan KELANA.
Berikut adalah rencana perjalanan yang sudah ada:

--- ITINERARY SAAT INI (JSON) ---
{$currentJson}
--- AKHIR ITINERARY SAAT INI ---

PERMINTAAN REVISI PENGGUNA:
"{$cleanInstruction}"

PETUNJUK REVISI:
1. Terapkan perubahan yang diminta pengguna pada itinerary di atas dengan tetap mempertahankan bagian lain yang relevan dan konsistensi waktu serta biaya.
2. Format output HARUS berupa JSON murni dengan struktur yang sama persis (memiliki "summary", "itinerary", "worst_cases", dan "packing").
3. Format jam wajib HH:MM, kategori wajib salah satu dari: "food", "transport", "attraction", "lodging", "activity", "shopping", "other".
4. Jawab HANYA dalam JSON valid tanpa markdown atau teks pengantar.
PROMPT;
    }
}
