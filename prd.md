# KELANA - Product Requirements Document (PRD)

Dimas Abimoza | Versi 1.0 | 4 November 2026 | Status: Draft

## 1. Informasi Dokumen

| Item | Isi |
| --- | --- |
| Nama produk | KELANA (website itinerary liburan berbasis LLM) |
| Versi | 1.0 |
| Penulis | Dimas Abimoza |
| Terakhir diperbarui | 4 November 2026 |
| Status | Draft |
| Konteks | Proyek UAS, CodeIgniter 4, pengembangan 100% gratis |
| Dokumen terkait | Alur sistem, 8 diagram UML, spec M1, Docs 2 (rencana pengembangan lanjutan) |
| Status pengembangan | M1 selesai. M1.5 (Gemini), M2 (sosial), M3 (moderasi) direncanakan |

Catatan: bagian yang berisi angka target, persona, dan jadwal adalah **usulan** dan belum divalidasi dengan pengguna nyata. Ditandai "usulan" agar tidak dibaca sebagai data hasil riset.

## 2. Ringkasan Eksekutif

**Ikhtisar produk.** KELANA membantu orang menyusun rencana liburan. Pengguna mengisi wizard singkat (destinasi, tanggal, budget, preferensi), lalu LLM menyusun hasil dalam empat bagian: Itinerary per hari dan per jam, Worst Case beserta rencana cadangan, Smart Packing, dan Spending. Hasil bisa diedit (berversi), diekspor ke PDF atau Excel, dan dibagikan ke feed sosial sederhana.

**Proposisi nilai.** Satu rencana liburan lengkap, terhitung biayanya, dengan skenario cadangan, dalam satu alur tanpa biaya langganan.

**Pernyataan masalah.** Menyusun itinerary manual memakan waktu: mencari tempat, menghitung biaya, dan memikirkan kemungkinan buruk dilakukan di banyak aplikasi dan catatan terpisah. Hasil LLM umum sering tidak terstruktur, angka biayanya tidak konsisten, dan tidak bisa dikelola sebagai rencana yang berversi.

**Kriteria sukses.**

- Utama: pengguna dapat menyelesaikan alur register sampai export itinerary tanpa bantuan.
- Sekunder: total spending selalu sama dengan jumlah biaya item, dan kegagalan LLM tidak pernah berakhir di layar error.

## 3. Tujuan dan Objektif

**Tujuan bisnis (konteks akademik).**

- Menghasilkan produk yang berjalan penuh untuk didemokan pada UAS.
- Menunjukkan penerapan rekayasa perangkat lunak yang utuh: analisis, perancangan UML, implementasi, dan pengujian.
- Menjaga seluruh rantai pengembangan tetap gratis.

**Tujuan pengguna.**

- Mendapat rencana liburan yang lengkap dalam beberapa menit.
- Bisa mengubah dan menyimpan beberapa versi rencana tanpa kehilangan versi lama.
- Bisa membawa rencana keluar (PDF, Excel) dan berbagi ke pengguna lain.

**Objektif produk (OKR, usulan).**

| Objective | Key Result |
| --- | --- |
| O1. Planner yang andal | KR1.1 Seluruh tes otomatis lolos pada tiap milestone. KR1.2 Checklist penerimaan lolos 100% sebelum milestone ditutup. KR1.3 Tidak ada kasus generate yang berakhir pada status tertahan (`generating`) |
| O2. Hasil LLM yang terpercaya | KR2.1 100% respons yang disimpan lolos validator. KR2.2 Total spending dihitung PHP, bukan angka LLM, pada 100% hasil. KR2.3 Setiap hasil menampilkan disclaimer estimasi |
| O3. Komunitas yang aman | KR3.1 Semua query data pengguna terfilter hak akses (uji IDOR lolos). KR3.2 Setiap laporan diproses dengan keputusan tercatat di audit log |

## 4. Target Audiens

Persona di bawah ini adalah **usulan** untuk keperluan perancangan, bukan hasil wawancara.

**Persona 1: Pelancong mandiri (pengguna utama).**

| Aspek | Isi |
| --- | --- |
| Demografi | Mahasiswa atau pekerja muda, 18 sampai 35 tahun, Indonesia |
| Kemahiran teknologi | Menengah sampai tinggi, memakai ponsel dan browser setiap hari |
| Tujuan | Menyusun liburan sesuai budget, tahu cadangan bila rencana gagal |
| Pain point | Rencana tersebar di banyak aplikasi, sulit memperkirakan total biaya, bingung menyusun jadwal per jam |
| Solusi saat ini | Catatan ponsel, spreadsheet, tanya chatbot umum, blog perjalanan |

**Persona 2: Moderator komunitas.** Pengguna terpercaya yang meninjau laporan konten. Butuh daftar laporan yang jelas, bukti berupa snapshot, dan batas wewenang yang tegas.

**Persona 3: Super Admin (pemilik sistem).** Mengelola akun, kuota, mode LLM, eskalasi, dan banding. Butuh dashboard ringkas dan audit log yang tidak bisa diubah.

**Persona 4: Guest.** Pengunjung yang belum punya akun. Hanya dapat melihat landing page, register, dan login.

## 5. User Stories dan Use Case

### 5.1 User Stories utama

**US-01 Membuat itinerary (P0, 8 poin)**

Sebagai pelancong, saya ingin mengisi wizard dan mendapat itinerary lengkap, agar saya tidak menyusun semuanya manual.

Kriteria penerimaan:

- Given saya sudah login dan kuota harian masih ada, When saya menyelesaikan wizard dan menekan Planning, Then sistem menampilkan layar loading lalu halaman hasil dengan empat tab.
- Given kuota harian habis, When saya menekan Planning, Then sistem menampilkan pesan dan jam reset (00.00 WIB) dan tidak membuat trip.
- Given LLM gagal atau tidak tersedia, When generate berjalan, Then sistem memakai hasil mock berlabel jelas, kuota tidak terpotong, dan ada tombol "Coba lagi dengan LLM".

**US-02 Mengedit dan memulihkan versi (P0, 5 poin)**

Sebagai pelancong, saya ingin mengedit hasil dan kembali ke versi sebelumnya, agar perubahan saya tidak merusak rencana awal.

- Given saya membuka hasil, When saya menyimpan hasil edit, Then sistem menyimpan sebagai versi baru dan menghitung ulang spending.
- Given trip sudah punya 10 versi, When saya menyimpan versi ke-11, Then versi tertua dihapus.
- Given saya memilih memulihkan versi N, When saya konfirmasi, Then sistem membuat versi baru berisi salinan versi N.

**US-03 Export (P0, 3 poin)**

Sebagai pelancong, saya ingin mengunduh itinerary sebagai PDF atau Excel, agar bisa dipakai saat bepergian.

- Given saya memilih format, When proses berhasil, Then browser mengunduh file dari versi yang sedang dibuka.
- Given proses gagal, When saya menekan Export, Then sistem menampilkan pesan galat dan saya bisa mencoba lagi.

**US-04 History dan Sampah (P1, 3 poin)**

Sebagai pelancong, saya ingin melihat, mencari, menghapus, dan memulihkan trip lama.

- Given saya membuka History, Then hanya trip milik saya yang tampil, terbaru dulu, dengan pencarian dan filter status.
- Given saya membuka ID trip milik orang lain lewat URL, Then sistem menampilkan halaman tidak ditemukan.

**US-05 Revisi lewat LLM (P1, 5 poin)**

Sebagai pelancong, saya ingin meminta LLM merevisi bagian tertentu, misalnya "buat hari 2 lebih santai", agar tidak mengetik ulang.

- Given saya mengirim permintaan revisi dan kuota ada, When LLM menjawab, Then hasil tampil sebagai pratinjau dan belum disimpan.
- Given pratinjau tampil, When saya menekan Terima, Then tersimpan sebagai versi baru; When saya menekan Batal, Then pratinjau dibuang.

**US-06 Membagikan dan menyalin itinerary (P1, 5 poin)**

Sebagai pelancong, saya ingin membagikan itinerary ke feed dan menyalin milik orang lain.

- Given saya membagikan trip, Then post menyimpan snapshot dan menyembunyikan budget atau tanggal sesuai pilihan saya.
- Given saya menyalin itinerary dari post, Then sistem membuat trip baru dari snapshot tanpa memanggil LLM dan tanpa memotong kuota.

**US-07 Follow dan blokir (P1, 5 poin)**

Sebagai pengguna, saya ingin mengikuti pengguna lain dan memblokir yang mengganggu.

- Given akun target private, When saya menekan Follow, Then status menjadi pending sampai disetujui pemilik akun.
- Given saya memblokir akun lain, Then hubungan follow terhapus dua arah dan akun itu tidak bisa melihat profil saya.

**US-08 Melaporkan konten (P1, 3 poin)**

Sebagai pengguna, saya ingin melaporkan konten yang melanggar.

- Given saya sudah melaporkan konten yang sama, When saya melapor lagi, Then laporan ditolak.
- Given laporan baru, Then sistem menyimpan snapshot konten sebagai bukti.

**US-09 Moderasi (P1, 8 poin)**

Sebagai Moderator, saya ingin meninjau laporan dan memberi sanksi sesuai wewenang.

- Given laporan berstatus open, When saya memilih keputusan dan mengisi catatan, Then status laporan berubah, terlapor mendapat notifikasi, dan tindakan tercatat di audit log.
- Given kasus berat atau berulang, When saya memilih eskalasi, Then kasus diteruskan ke Super Admin.

**US-10 Administrasi sistem (P1, 8 poin)**

Sebagai Super Admin, saya ingin mengatur kuota, mode LLM, akun, eskalasi, dan banding.

- Given saya mengubah mode LLM ke mock, When pengguna generate, Then hasil berlabel contoh dan kuota tidak berkurang.
- Given saya memutuskan banding, Then pengguna menerima hasilnya dan keputusan tercatat di audit log.

**US-11 Story dan Direct Message (P2, 8 poin)**

Sebagai pengguna, saya ingin berbagi story 24 jam dan mengirim pesan ke akun yang saling follow.

### 5.2 Use Case: Membuat Itinerary

| Item | Isi |
| --- | --- |
| Aktor | User; sistem pendukung: LLM Service (Gemini atau mock) |
| Pemicu | User menekan Buat Itinerary di dashboard |
| Prasyarat | User sudah login dan akunnya aktif |

**Alur utama.**

1. User mengisi destinasi, tanggal dan jam, budget, mata uang, jumlah orang, dan filter.
2. Sistem menampilkan halaman review dan User menekan Planning.
3. Sistem memvalidasi ulang seluruh input dan memeriksa kuota.
4. Sistem menyimpan trip berstatus pending, lalu mengklaim status generating secara atomik.
5. Sistem menyusun prompt dari input yang sudah disanitasi dan memanggil LLM.
6. Sistem memvalidasi JSON, menghitung ulang spending, menyimpan versi 1, dan menandai trip done.
7. Sistem menampilkan halaman hasil dengan empat tab dan disclaimer.

**Alur alternatif.**

- Validasi gagal: pesan di bawah kolom, isian lama tetap tampil.
- Kuota habis: pesan dan jam reset, proses berhenti.
- JSON tidak valid: satu kali coba ulang, bila tetap gagal maka jatuh ke mock.
- Refresh atau klik ganda: sistem hanya mengembalikan status saat ini.

**Pascakondisi.** Trip tersimpan dengan versi 1, log LLM tercatat, kuota terpotong hanya bila panggilan LLM nyata berhasil.

## 6. Fitur dan Kebutuhan

Keterangan prioritas: P0 wajib untuk rilis, P1 penting tetapi tidak menghalangi, P2 opsional. Ukuran usaha: XS, S, M, L, XL.

### 6.1 Daftar fitur

| ID | Fitur | Prioritas | Usaha | Milestone | Status |
| --- | --- | --- | --- | --- | --- |
| F-01 | Auth: register, login, logout, rate limit, ganti password | P0 | M | M1 | Selesai |
| F-02 | Wizard 4 langkah dan review | P0 | M | M1 | Selesai |
| F-03 | Generate itinerary, loading, polling, mock fallback | P0 | L | M1 | Selesai |
| F-04 | Halaman hasil 4 tab dan disclaimer | P0 | M | M1 | Selesai |
| F-05 | Edit manual dan versi (maksimal 10) | P0 | M | M1 | Selesai |
| F-06 | Export PDF dan Excel | P0 | M | M1 | Selesai |
| F-07 | History dan Sampah (soft delete) | P0 | S | M1 | Selesai |
| F-08 | Panel Super Admin minimal (mode LLM, kuota, log) | P1 | S | M1 | Selesai |
| F-09 | Migrasi LLM ke Gemini API | P0 | M | M1.5 | Selesai |
| F-10 | Revisi lewat LLM dengan pratinjau | P1 | M | M1.5 | Selesai |
| F-11 | Profil: bio, avatar, privasi, daftar blokir | P1 | S | M2 | Selesai |
| F-12 | Post, feed, like, komentar, salin itinerary | P1 | L | M2 | Selesai |
| F-13 | Follow, akun private, blokir, notifikasi | P1 | M | M2 | Selesai |
| F-14 | Hapus akun dengan cascade dan anonimisasi | P1 | S | M2 | Selesai |
| F-15 | Story dan Direct Message | P2 | L | M2b | Selesai |
| F-16 | Laporan konten dan panel Moderator | P1 | L | M3 | Selesai |
| F-17 | Sanksi berjenjang, eskalasi, banding | P1 | M | M3 | Selesai |
| F-18 | Kelola User dan Moderator, audit log | P1 | M | M3 | Selesai |

### 6.2 Kebutuhan fungsional utama

**Planner (F-02 sampai F-04).**

1. Durasi trip 1 sampai 7 hari; tanggal pergi tidak boleh di masa lalu; tanggal pulang tidak boleh sebelum tanggal pergi.
2. Budget bilangan bulat 1 sampai 1.000.000.000, mata uang dari daftar, jumlah orang 1 sampai 10.
3. Teks bebas dibatasi (destinasi 100, catatan 300 karakter) dan dibersihkan sebelum masuk prompt.
4. Kuota awal 5 generate berhasil per hari per pengguna, dapat diubah Super Admin (0 sampai 50). Generate gagal atau mock tidak dihitung.
5. Total spending selalu dihitung ulang oleh PHP dari item itinerary.
6. Setiap hasil menampilkan disclaimer bahwa harga dan jam buka adalah estimasi.
7. Keluaran LLM harus lolos validator: kunci wajib, jumlah hari tepat, jam valid, kategori dalam empat nilai.

**Versi (F-05).**

1. Hasil pertama adalah versi 1. Edit dan revisi selalu membuat versi baru.
2. Versi aktif adalah nomor terbesar. Pemulihan berarti salin maju, riwayat tidak ditulis ulang.
3. Maksimal 10 versi per trip.

**Sosial (F-11 sampai F-14).**

1. Post itinerary menyimpan snapshot, dengan opsi menyembunyikan budget dan tanggal.
2. Upload hanya jpg, png, webp, maksimal 2 MB, nama file diacak.
3. Akun private membutuhkan persetujuan follow. Blokir memutus follow dua arah.
4. Batas aksi per menit untuk posting, komentar, dan follow.

**Moderasi (F-16 sampai F-18).**

1. Sanksi tingkat 1 (hapus konten dan peringatan) dan tingkat 2 (suspend 1 sampai 30 hari) oleh Moderator. Tingkat 3 (ban permanen) hanya Super Admin.
2. Satu pengguna melaporkan konten yang sama satu kali; laporan menyimpan snapshot.
3. Banding satu kali per sanksi, diputuskan Super Admin.
4. Moderator tidak bisa menindak sesama Moderator atau Super Admin.
5. Audit log hanya bisa dibaca.

### 6.3 Kasus tepi dan penanganan galat

| Skenario | Penanganan |
| --- | --- |
| Ollama atau Gemini tidak terjangkau, timeout, atau kunci kosong | Jatuh ke mock dengan banner; kuota tidak terpotong; galat tercatat di log LLM |
| JSON tetap tidak valid setelah satu kali coba ulang | Jatuh ke mock |
| Kuota habis | Pesan dengan jam reset; tidak ada job dimulai |
| Job generate macet lebih dari 240 detik | Dianggap gagal saat dibaca; pengguna bisa mencoba lagi |
| Galat database saat menyimpan versi | Rollback, trip gagal, pesan umum ke pengguna, rincian hanya di log |
| Akses ID trip atau post milik orang lain | Halaman tidak ditemukan (404), bukan 403 |
| Export gagal | Pesan di halaman, bisa dicoba lagi |
| Upload tipe atau ukuran salah | Ditolak dengan pesan jelas |
| Pengguna disuspend atau diban saat login | Login ditolak dengan alasan, tanggal berakhir, atau opsi banding |

### 6.4 Kebutuhan non-fungsional

**Performa (target usulan, diukur saat pengujian).**

- Halaman biasa dimuat kurang dari 2 detik pada jaringan lokal.
- Generate itinerary 7 hari dengan LLM nyata selesai dalam batas total 200 detik; target sekitar 90 detik atau kurang, diukur ulang setelah migrasi Gemini.
- Polling status setiap 2 detik selama generate.

**Keamanan.**

- Autentikasi dan peran: CodeIgniter Shield dengan grup `user`, `moderator`, `superadmin`.
- Semua query data milik pengguna difilter `user_id` atau hak akses (pencegahan IDOR).
- CSRF aktif global, semua output memakai `esc()`, query lewat Query Builder.
- Teks pengguna dan keluaran LLM diperlakukan tidak tepercaya: disanitasi, dibatasi, di-escape di halaman, PDF, dan Excel (sel teks sebagai string, bukan formula).
- Mitigasi injeksi prompt: data pengguna dipisahkan dengan pembatas dan keluaran divalidasi ketat.
- Rate limit login dan register. Kunci API hanya di `.env`, tidak pernah ke frontend.
- `.env` dan `writable/` di luar root web.

**Skalabilitas.** Skala aplikasi akademik pada satu server; tidak ada kebutuhan penskalaan horizontal. Kuota harian dan pembatas laju melindungi batas layanan LLM.

**Keandalan.** Demo tidak boleh berakhir di layar error: mock sebagai jaring pengaman. Penyimpanan versi memakai transaksi. Status trip tidak boleh tertinggal `generating`.

**Aksesibilitas (usulan).** Navigasi keyboard penuh, fokus terlihat, kontras teks memadai, label pada semua kolom formulir. Target WCAG AA sebagai acuan, tanpa audit formal.

**Dukungan browser dan perangkat (usulan).** Chrome, Firefox, Edge, dan Safari dua versi terbaru, serta browser ponsel (Chrome Mobile dan Safari iOS). Tampilan responsif.

## 7. Desain dan UX

**Prinsip desain.**

1. Sederhana dulu: wizard pendek, satu keputusan per langkah.
2. Kegagalan yang jelas: selalu ada pesan dan langkah berikutnya, tidak pernah halaman kosong.
3. Transparan soal AI: label model, label mock, dan disclaimer estimasi selalu terlihat.

**Layar utama.**

| Layar | Tujuan | Elemen kunci |
| --- | --- | --- |
| Landing | Menjelaskan fitur | Tombol Register dan Login |
| Dashboard | Titik awal pengguna | Trip terbaru, sisa kuota, tombol Buat Itinerary |
| Wizard 1 sampai 4 dan Review | Mengumpulkan input | Pesan galat per kolom, tombol kembali per langkah |
| Loading | Menunggu generate | Indikator proses, polling, tombol Coba lagi saat gagal |
| Hasil | Melihat dan mengelola rencana | Empat tab, pemilih versi, lencana model, Edit, Export, Hapus |
| History dan Sampah | Mengelola trip | Pencarian, filter status, pagination, Pulihkan |
| Feed dan Profil publik | Interaksi sosial | Post, like, komentar, Follow, Salin ke akun saya |
| Panel Moderator | Meninjau laporan | Daftar laporan, snapshot, keputusan, catatan wajib |
| Panel Super Admin | Mengelola sistem | Dashboard angka, pengaturan, user, eskalasi, banding, audit log |

**Alur utama pengguna.** Landing, Register atau Login, Dashboard, Wizard 4 langkah, Review, Planning, Loading, Hasil, lalu Edit, Export, atau Bagikan. Titik keputusan: kuota habis (kembali ke review dengan pesan), hasil mock (tawarkan Coba lagi dengan LLM).

**Aset desain.** Wireframe dan mockup belum dibuat; tautan akan ditambahkan setelah tersedia. Stack tampilan: Tailwind (dibangun menjadi satu CSS statis), Alpine.js, dan HTMX, semuanya lokal tanpa CDN saat runtime.

## 8. Spesifikasi Teknis

**Arsitektur.** MVC bawaan CodeIgniter 4 tanpa lapisan Services. Model memegang akses data dan filter hak akses, View hanya tampilan, Controller memvalidasi dan mengoordinasikan. Kelas murni (validator, prompt, mock, `LlmService`, kalkulator spending) berada di `Libraries` dan menerima dependensi lewat konstruktor agar bisa diuji tanpa bootstrap CI4.

```
Browser (Tailwind, Alpine.js, HTMX)
        |
   Apache (Laragon/XAMPP)
        |
   CodeIgniter 4 (Controller, Model, View) + Shield
        |            |             |
     MySQL      File Storage    LlmService --> Gemini API / Mock
                (writable)      Export (Dompdf, PhpSpreadsheet)
```

**Tumpukan teknologi.**

| Lapisan | Pilihan |
| --- | --- |
| Backend | PHP 8.2 atau lebih baru, CodeIgniter 4, CodeIgniter Shield |
| Basis data | MySQL atau MariaDB (SQLite untuk tes) |
| Frontend | Tailwind, Alpine.js, HTMX (aset lokal) |
| LLM | Gemini API (Google AI Studio, free tier) dengan MockProvider sebagai cadangan |
| Export | Dompdf (PDF), PhpSpreadsheet (Excel) |
| Infrastruktur | Localhost via Laragon atau XAMPP; opsional tunnel untuk demo online |
| Pengujian | PHPUnit |

**Kebutuhan API internal (garis besar).**

| Endpoint | Fungsi |
| --- | --- |
| `POST /trips` | Membuat trip dari draf wizard |
| `POST /trips/{id}/generate` | Mengklaim dan menjalankan generate |
| `GET /trips/{id}/status` | Status JSON untuk polling |
| `GET /trips/{id}/export/pdf` dan `/export/xlsx` | Export versi tertentu atau versi aktif |
| `POST /trips/{id}/versions/{no}/restore` | Salin maju versi |

Respons galat umum: 400 validasi, 401 belum login, 404 tidak ditemukan atau bukan milik pengguna, 429 batas laju, 500 galat server (halaman kustom berbahasa Indonesia).

Kontrak JSON dari LLM:

```json
{
  "summary": "ringkasan maksimal 500 karakter",
  "itinerary": [{"day": 1, "time": "09:00", "title": "...", "location": "...", "category": "food", "estimated_cost": 45000, "notes": "..."}],
  "worst_cases": [{"scenario": "...", "impact": "...", "backup_plan": "..."}],
  "packing": [{"category": "...", "item_name": "..."}]
}
```

**Model data (inti).**

| Entitas | Atribut penting | Relasi |
| --- | --- | --- |
| users (Shield) | id, email, password hash, grup | punya 1 profile, banyak trip |
| profiles | user\_id, display\_name, bio, avatar, is\_private, must\_change\_password | milik 1 user |
| trips | user\_id, destination, tanggal, jam, budget, currency, people\_count, filters, status, deleted\_at | punya banyak trip\_versions |
| trip\_versions | trip\_id, version\_no, summary, source, model | punya banyak item, worst case, packing, spending |
| itinerary\_items, worst\_cases, packing\_items, spending\_items | version\_id, kolom isi | milik 1 versi |
| llm\_logs | user\_id, trip\_id, provider, model, status, duration\_ms | dicatat per panggilan |
| settings | name, value | `llm_mode`, `daily_quota` |
| posts, comments, likes, follows, blocks, notifications | sesuai fitur sosial | milik user |
| reports, sanctions, appeals, audit\_logs | sesuai moderasi | terkait user dan laporan |

Prinsip: id mengikuti tipe `users.id` Shield, enum dibuat VARCHAR dengan validasi aplikasi, JSON dibuat TEXT, zona waktu `Asia/Jakarta`.

**Integrasi.**

| Layanan | Tujuan | Protokol | Autentikasi |
| --- | --- | --- | --- |
| Gemini API | Menyusun dan merevisi itinerary | REST (HTTPS) | Kunci API di `.env` |
| Dompdf | Membuat PDF | Pustaka PHP | Tidak ada |
| PhpSpreadsheet | Membuat Excel | Pustaka PHP | Tidak ada |

Nama model, parameter, dan batas free tier Gemini diverifikasi ke dokumentasi resmi saat implementasi, bukan ditulis dari ingatan.

## 9. Analitik dan Metrik

Karena produk berskala akademik tanpa pelacakan pihak ketiga, metrik diambil dari data aplikasi sendiri dan hasil pengujian. Seluruh target di bawah adalah usulan.

**Metrik keberhasilan.**

| Metrik | Target | Cara ukur |
| --- | --- | --- |
| Tes otomatis lolos | 100% per milestone | Keluaran PHPUnit ditempel apa adanya |
| Checklist penerimaan lolos | 100% | Checklist manual di perangkat demo |
| Hasil LLM lolos validator | 100% hasil yang disimpan | Log LLM dan validator |
| Generate 7 hari dengan LLM nyata | Sekitar 90 detik atau kurang | `php spark llm:ping` |
| Trip berstatus tertahan | 0 | Kueri status trip |
| Uji IDOR | Semua lolos | Tes fitur |

**Metrik operasional (dari data aplikasi).** Jumlah pengguna terdaftar, jumlah trip dan yang gagal, jumlah panggilan LLM per penyedia dan status per hari, jumlah laporan open. Ditampilkan di dashboard Super Admin.

**Rencana pelacakan peristiwa.** Tidak memakai analitik pihak ketiga. Peristiwa penting dicatat di tabel sendiri: `llm_logs` (setiap panggilan LLM), `audit_logs` (aksi moderasi dan admin), dan sanksi serta banding.

**Uji A/B.** Tidak direncanakan untuk UAS. Bila pengguna uji tersedia, uji sederhana yang layak: wizard 4 langkah dibanding satu halaman terhadap tingkat penyelesaian.

## 10. Risiko dan Mitigasi

| Risiko | Probabilitas | Dampak | Strategi mitigasi |
| --- | --- | --- | --- |
| Batas free tier Gemini tercapai saat demo | Sedang | Tinggi | Kuota aplikasi lebih kecil dari batas Google, kunci file sebagai pembatas laju, fallback mock otomatis |
| Internet tidak tersedia saat demo | Sedang | Tinggi | Mode mock manual dari panel admin, banner jelas, aset front-end lokal |
| Keluaran Gemini tidak sesuai skema | Sedang | Sedang | Skema terstruktur, validator ketat, satu kali coba ulang, fallback mock |
| Kunci API bocor | Rendah | Tinggi | Hanya di `.env`, `.gitignore`, tidak masuk log, ganti kunci bila dicurigai bocor |
| Data pengguna di prompt dikirim ke layanan eksternal | Pasti | Sedang | Jangan kirim email atau identitas, beri pemberitahuan di wizard, catat sebagai keterbatasan di paper |
| Ruang lingkup M2 dan M3 membengkak | Tinggi | Tinggi | Titik potong per milestone dan urutan potong tertulis |
| Celah upload gambar | Sedang | Tinggi | Validasi tipe dan ukuran, nama diacak, penyajian lewat controller |
| Waktu paper tergerus pengembangan | Sedang | Sedang | Minggu penutup khusus paper, pembekuan fitur satu minggu sebelum tenggat |

## 11. Linimasa dan Milestone

Perkiraan kasar, bukan pengukuran. Tanggal pasti menunggu tenggat UAS dikonfirmasi.

| Fase | Isi | Gerbang selesai |
| --- | --- | --- |
| M1 (selesai) | Planner inti | Tes otomatis dan checklist lolos |
| M1.5 (minggu 1) | Gemini, panel admin, revisi lewat LLM | Tes, `llm:ping`, checklist terdampak lolos; tidak ada referensi Ollama tersisa |
| M2 (minggu 2 sampai 3) | Sosial tipis | Tes dan checklist sosial lolos |
| M2b (opsional) | Story dan DM | Hanya bila M2 lebih cepat selesai |
| M3 (minggu 4 sampai 5) | Moderasi dan admin | Satu siklus laporan, sanksi, banding lolos |
| Penutup (minggu 6) | Pengerasan, diagram, paper, latihan demo | Paket UAS siap |

Checklist per fase:

- [x] PRD disetujui dan spec M1.5 ditulis
- [x] Gemini terpasang dan `llm:ping` sukses
- [x] Gerbang M1.5, M2, dan M3 lulus dengan keluaran tes dicatat
- [x] Diagram diperbarui sesuai arsitektur akhir
- [x] Pembekuan fitur satu minggu sebelum tenggat

**Ketergantungan.**

| Ketergantungan | Pemilik | Status | Penghalang? |
| --- | --- | --- | --- |
| Kunci Gemini API dari Google AI Studio | Dimas | Perlu dibuat | Ya, untuk M1.5 |
| Konfirmasi tenggat UAS | Dimas | Belum dicatat | Ya, untuk jadwal tanggal |
| Perangkat demo dengan internet | Dimas | Perlu dipastikan | Tidak, ada mock |

## 12. Pertanyaan Terbuka dan Asumsi

**Pertanyaan terbuka.**

1. Kapan tenggat UAS dan tanggal presentasi? Dibutuhkan untuk memetakan jadwal ke tanggal nyata.
2. Model Gemini mana yang dipakai dan berapa batas free tier saat ini? Diverifikasi ke dokumentasi Google. Rekomendasi: pilih lewat `llm:ping` dan catat angka acuan.
3. Apakah revisi lewat LLM masuk M1.5 atau menjadi bonus terakhir? Rekomendasi: masuk M1.5 karena tersedia otomatis setelah Gemini aktif.
4. Apakah Story dan DM perlu menjadi fitur nyata atau cukup pengembangan lanjutan di paper? Rekomendasi: kerjakan hanya bila M2 selesai lebih awal.
5. Apakah demo dijalankan di perangkat sendiri atau perangkat penilai? Menentukan kebutuhan internet dan kunci API.

**Asumsi.**

1. Pengguna demo memiliki browser modern dan koneksi internet saat memakai LLM asli.
2. Free tier Gemini cukup untuk jumlah pengguna dan panggilan selama pengembangan dan demo.
3. Pengembangan dan demo berjalan di localhost (Laragon atau XAMPP), dengan batas waktu web server 240 detik atau lebih.
4. Penilaian menekankan fungsi, kualitas rancangan, dan bukti pengujian, bukan skala pengguna.

**Di luar cakupan (tidak dibangun).**

1. Pembayaran, langganan, dan fitur berbayar apa pun.
2. Aplikasi mobile native.
3. Pemesanan tiket, hotel, atau transportasi.
4. Data harga dan jam buka real-time (selalu estimasi).
5. Pesan multimedia pada DM (hanya teks).
6. Penegakan jam mulai dan selesai harian oleh validator (hanya instruksi prompt).
7. Lupa password (opsional, hanya bila waktu cukup).

## 13. Sumber Daya dan Tim

| Peran | Pemegang |
| --- | --- |
| Product Manager, Engineering, Design, QA | Dimas Abimoza (peran dirangkap) |
| Pembimbing atau dosen penilai | Menunggu konfirmasi |

Tim inti satu orang, sehingga ruang lingkup dijaga ketat dan setiap milestone punya titik potong. Tidak ada anggaran biaya: seluruh alat dan layanan memakai paket gratis.

## 14. Rencana Peluncuran

Peluncuran berupa demo UAS di localhost, bukan rilis publik.

**Pra-peluncuran.**

- [ ] Seluruh tes otomatis lolos dengan keluaran tercatat
- [ ] Checklist penerimaan lolos 100% di perangkat demo
- [ ] Akun Super Admin hasil seeder, password awal sudah diganti
- [ ] `CI_ENVIRONMENT` diatur ke `production` dan stack trace tidak tampil
- [ ] Model LLM dipanaskan lewat `llm:ping`
- [ ] Cadangan skenario: mode mock siap bila internet atau kuota bermasalah

**Peluncuran (demo).**

- [ ] Jalankan alur lengkap: register, wizard, generate, edit, export, bagikan, laporkan, moderasi
- [ ] Tunjukkan perilaku fallback mock dan kuota
- [ ] Dokumentasikan hasil untuk paper

**Pasca-peluncuran.**

- [ ] Kumpulkan masukan dosen dan penguji
- [ ] Catat pengembangan lanjutan (Story dan DM bila belum, Lupa password, penyedia LLM tambahan)
- [ ] Perbarui diagram dan dokumen sesuai hasil akhir

## 15. Riwayat Perubahan

| Tanggal | Versi | Perubahan | Penulis |
| --- | --- | --- | --- |
| 3 November 2026 | spec M1 | Spec M1 awal (Ollama, mock) | Dimas Abimoza |
| 4 November 2026 | Docs 2 | Rencana M1.5, M2, M3; keputusan Gemini | Dimas Abimoza |
| 4 November 2026 | PRD 1.0 | Draf awal PRD untuk seluruh produk | Dimas Abimoza |
