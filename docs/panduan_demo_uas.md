# KELANA - Panduan & Skrip Skenario Demo Pengujian UAS

**Aplikasi:** KELANA - Sistem Perencana Liburan Cerdas Berbasis LLM  
**Pengembang:** Dimas Abimoza  
**Basis Teknologi:** CodeIgniter 4, CodeIgniter Shield, Google Gemini API / MockProvider, Dompdf, PhpSpreadsheet, Tailwind CSS, Alpine.js, HTMX  
**Status Pengujian:** 35 Tests, 134 Assertions, 100% OK  

---

## 1. Persiapan Awal Sebelum Presentasi

### 1.1 Menjalankan Server Lokal & Memeriksa Ekstensi
Pastikan Apache & MySQL di XAMPP/Laragon telah aktif. Jalankan server aplikasi pada terminal:
```powershell
# Di direktori d:\Project\kelana
php spark serve
```
Akses aplikasi melalui peramban: `http://localhost:8080`.

### 1.2 Menjalankan Diagnostik Model LLM (Gemini / Mock)
Jalankan perintah Spark untuk memperlihatkan status konektivitas model ke dosen penguji:
```powershell
php spark llm:ping
```
*Catatan:*
- Jika API Key terisi di `.env`, diagnostik akan mengukur latensi real-time Google Gemini.
- Jika API Key kosong atau internet tidak tersedia, sistem otomatis memperlihatkan uji fallback MockProvider yang aman.

### 1.3 Kredensial Akun Bawaan Demo

| Akun / Peran | Email | Kata Sandi | Tujuan Demo |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `superadmin@kelana.test` | `SuperAdmin123!` | Kontrol kuota, saklar mode LLM, putusan banding, ban permanen, audit log. |
| **Moderator** | `moderator@kelana.test` | `Moderator123!` | Review laporan konten berbukti snapshot, peringatan L1, suspend L2. |
| **User Utama (Dimas)** | `dimas@kelana.test` | `User12345!` | Planner wizard, edit berversi, revisi AI, ekspor, stories, DM. |
| **User Teman (Nisa)** | `nisa@kelana.test` | `User12345!` | Feed sosial, salin rencana (0 kuota), mutual follow, interaksi chat DM. |

---

## 2. Urutan Skenario Demo untuk Dosen / Penguji

### Skenario 1: Landing Page & Filosofi Keamanan (Shield & Tanpa CDN)
1. Buka `http://localhost:8080`.
2. Tunjukkan **Landing Page** yang bersih dan responsif.
3. *Poin Teknis:* Buka *Inspect Element* -> *Network*. Tunjukkan bahwa seluruh aset JS/CSS (`tailwind.js`, `alpine.min.js`, `htmx.min.js`, `fontawesome.min.css`) dimuat secara **lokal dari `public/assets/`** tanpa CDN eksternal. Aplikasi tahan terhadap gangguan internet pada aset front-end.
4. Tunjukkan kartu panduan demo akun cepat di bagian bawah landing page.

---

### Skenario 2: Wizard 4-Langkah & Generate Itinerary Cerdas
1. Masuk menggunakan akun **Dimas** (`dimas@kelana.test`).
2. Masuk ke menu **Buat Itinerary** (`/trips/new`):
   - **Langkah 1:** Destinasi (misal: `Yogyakarta`), Tanggal keberangkatan & kepulangan.
   - **Langkah 2:** Budget (misal: `Rp 3.500.000`), Mata uang `IDR`, Jumlah orang `2`.
   - **Langkah 3:** Preferensi (Gaya: *Budaya*, *Kuliner*, Tempo: *Santai*, Diet: *Halal*), Catatan: `Fokus eksplorasi kuliner malam dan candi`.
   - **Langkah 4:** Halaman Review. Tunjukkan kalkulasi durasi otomatis dan disclaimer estimasi AI.
3. Klik **Buat Rencana Liburan**.
4. Sistem masuk ke layar **Loading & Polling** (`/trips/{id}/loading`).
   - *Poin Teknis:* Tunjukkan polling asinkronus tiap 2 detik tanpa freeze peramban, dilindungi `FileLock` atomik agar tidak terjadi klik ganda.
5. Halaman hasil terbuka menampilkan **4 Tab Utama**:
   - **Tab 1: Itinerary:** Jadwal terstruktur per hari dan jam, lokasi, kategori warna, dan catatan khusus.
   - **Tab 2: Worst Case:** Analisis risiko (cuaca, kemacetan, kelelahan) beserta rencana mitigasi darurat.
   - **Tab 3: Smart Packing:** Daftar bawaan kategori pakaian, dokumen, dan perlengkapan.
   - **Tab 4: Spending Breakdown:** Rincian biaya per kategori dan total anggaran.

---

### Skenario 3: Pembuktian Integritas Spending (Kompilasi Murni PHP)
1. Buka **Tab 4: Spending**.
2. *Poin Pengujian Akademik:* Jelaskan kepada dosen bahwa KELANA **tidak pernah mempercayai angka penjumlahan dari LLM** karena LLM rentan halusinasi aritmatika.
3. Seluruh rincian per kategori dan total pengeluaran dikalkulasi ulang oleh kelas murni [`SpendingCalculator.php`](file:///d:/Project/kelana/app/Libraries/SpendingCalculator.php) pada backend PHP.

---

### Skenario 4: Multi-Versioning & Revisi Interaktif via AI
1. Pada halaman hasil trip, klik tombol **Edit Manual**:
   - Ubah salah satu biaya atau judul kegiatan (misal: biaya makan diubah dari 50.000 menjadi 75.000).
   - Simpan perubahan. Sistem otomatis membuat **Versi 2** tanpa menghapus Versi 1.
2. Tunjukkan dropdown pemilih versi di header trip: pilih kembali **Versi 1**, maka data lama kembali utuh.
3. Klik tombol **Revisi Cerdas AI**:
   - Ketik permintaan: `Ubah hari kedua agar lebih banyak wisata belanja oleh-oleh dan kurangi wisata fisik`.
   - Klik **Kirim Revisi**.
   - Tunjukkan **Modal Pratinjau Revisi**: pengguna dapat membaca pratinjau sebelum menyetujui.
   - Klik **Terima Revisi**. Versi 3 resmi terbentuk dengan sumber `revision`.

---

### Skenario 5: Ekspor Dokumen Profesional (PDF & Excel)
1. Pada trip aktif, klik dropdown **Ekspor**:
   - Klik **Unduh PDF**: Dokumen PDF resmi ter-generate via Dompdf lengkap dengan kop KELANA, 4 tab, dan nomor versi aktif.
   - Klik **Unduh Excel**: Lembar kerja multi-sheet ter-generate via PhpSpreadsheet dengan format terstruktur.
2. *Poin Keamanan:* Buka berkas Excel dan jelaskan penerapan mitigasi **Formula Injection** (`DataType::TYPE_STRING`) yang memastikan masukan teks tidak dieksekusi sebagai formula jahat di Excel.

---

### Skenario 6: Riwayat Trip & Tempat Sampah (Soft Delete & Restore)
1. Buka menu **Riwayat Trip** (`/trips`).
2. Klik tombol **Hapus** pada salah satu trip. Trip berpindah ke **Tempat Sampah** (`/trips/trash`).
3. Buka **Tempat Sampah**: tunjukkan tombol **Pulihkan** (trip kembali ke daftar aktif) dan tombol **Hapus Permanen**.
4. *Poin Keamanan (Uji IDOR):* Salin ID trip Dimas, lalu coba akses melalui akun Nisa. Sistem menampilkan pesan **404 Halaman Tidak Ditemukan** (bukan 403), mencegah enumerasi sumber daya pengguna lain.

---

### Skenario 7: Interaksi Sosial, Stories 24 Jam, & Salin Rencana (0 Kuota)
1. Bagikan salah satu trip Dimas ke **Feed Komunitas** (`/feed`):
   - Centang opsi sembunyikan budget jika ingin merahasiakan biaya.
2. **Stories 24 Jam (M2b):**
   - Klik tombol **+ Story Baru** di bilah atas Feed.
   - Unggah foto dan tuliskan caption singkat.
   - Tunjukkan lingkaran story yang muncul. Klik lingkaran untuk membuka **Fullscreen Modal Viewer** dengan navigasi tap/arrow.
   - *Poin Teknis:* Story hanya aktif selama 24 jam dan dapat dibersihkan via CLI `php spark stories:clean`.
3. Buka peramban terpisah (atau mode *Incognito*), login sebagai **Nisa** (`nisa@kelana.test`):
   - Buka `/feed`. Tunjukkan post trip yang dibagikan oleh Dimas.
   - Berikan **Like** (angka bertambah secara instan) dan tambahkan **Komentar**.
   - Klik tombol **Salin Rencana**: Trip Dimas langsung diduplikasi ke akun Nisa menjadi trip independen **tanpa memanggil LLM dan tanpa memotong kuota harian**.
4. **Direct Message Mutual Follow (M2b):**
   - Akun Dimas dan Nisa saling mengikuti (*mutual follow*).
   - Klik ikon amplop di navigasi atas (`/messages`).
   - Buka percakapan antara Dimas dan Nisa.
   - Ketik pesan dari Nisa. Pada jendela Dimas, pesan baru masuk otomatis via **polling HTMX 5 detik** tanpa reload halaman.
   - *Poin Keamanan:* Jika salah satu akun memblokir akun lain atau belum mutual follow, formulir chat otomatis terkunci.

---

### Skenario 8: Moderasi Komunitas, Sanksi Berjenjang, & Banding
1. Masih di akun Nisa: laporkan salah satu komentar/post yang dianggap melanggar etika dengan menekan tombol **Laporkan**.
   - Masukkan alasan: `Pelanggaran etika dan spam promosi`.
   - *Poin Teknis:* Sistem mengunci laporan dengan **Snapshot Konten** saat itu juga, sehingga jika pelaku mengedit/menghapus teksnya, barang bukti tetap tersimpan.
2. Logout, lalu login sebagai **Moderator** (`moderator@kelana.test`):
   - Masuk ke **Panel Moderator** (`/moderator`).
   - Tunjukkan antrean laporan berstatus *open* beserta bukti snapshot.
   - Terapkan **Sanksi Tingkat 2 (Suspend 7 Hari)** dengan catatan pertimbangan wajib.
3. Coba login kembali sebagai pengguna yang terkena sanksi:
   - Akses pengguna langsung dicegat oleh [`SanctionFilter.php`](file:///d:/Project/kelana/app/Filters/SanctionFilter.php) dan diarahkan ke `/sanctioned`.
   - Tunjukkan formulir **Pengajuan Banding (1x kesempatan)**. Isi alasan banding.
4. Login sebagai **Super Admin** (`superadmin@kelana.test`):
   - Masuk ke menu **Eskalasi & Banding** (`/admin/appeals`).
   - Klik **Setujui Banding**. Akun pengguna otomatis dipulihkan dan sanksi dicabut.
   - Buka menu **Audit Log** (`/admin/logs`): tunjukkan bahwa seluruh rekaman tindakan moderasi dan admin bersifat *append-only* (hanya-baca) dan tidak bisa dimanipulasi.

---

### Skenario 9: Ketahanan Sistem & Fallback Otomatis (Demo Anti-Error)
1. Di panel Super Admin (`/admin/settings`):
   - Ubah mode LLM dari `gemini` menjadi `mock`.
   - Simpan pengaturan.
2. Buat trip baru: sistem langsung menghasilkan itinerary lengkap berlabel jelas **[Contoh / Mock]** tanpa menyentuh kuota harian.
3. Kembalikan mode ke `gemini`, lalu simulasikan internet terputus (atau kunci API dinonaktifkan):
   - Sistem **tidak pernah menampilkan layar crash/error 500**.
   - Sistem menangkap gangguan koneksi secara elegan, memunculkan banner peringatan, dan secara otomatis mengalihkan proses ke `MockProvider` agar presentasi demo tetap berjalan mulus.

---

### Skenario 10: Eksekusi Otomatis PHPUnit Test Suite
Jalankan uji menyeluruh di hadapan penguji untuk membuktikan reliabilitas kode:
```powershell
php vendor/bin/phpunit --no-coverage
```
**Ekspektasi Output:**
```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.2.12
Configuration: D:\Project\kelana\phpunit.dist.xml

...................................                               35 / 35 (100%)

Time: 00:01.683, Memory: 52.00 MB

OK (35 tests, 134 assertions)
```
Tunjukkan bahwa **100% dari 35 skenario uji dan 134 asersi lulus tanpa kegagalan**.
