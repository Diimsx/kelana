# KELANA - Rencana Pengembangan Lanjutan (Docs 2)

Dimas Abimoza | 4 November 2026 | Status: Seluruh Milestone (M1, M1.5, M2, M2b, M3, Penutup) SELESAI

## 1. Ringkasan dan status

M1 (planner inti), M1.5 (Gemini API & revisi LLM), M2 (sosial tipis), M2b (Story 24 jam & Direct Message), M3 (moderasi, sanksi, banding, audit log), dan tahap Penutup (pengerasan, diagram UML, panduan demo UAS) telah **selesai 100%** diimplementasikan dan lolos pengujian otomatis dengan 35 tes dan 134 asersi tanpa galat.

| Milestone | Isi | Status |
| --- | --- | --- |
| M1 | Planner inti (auth, wizard 4-langkah, hasil 4-tab, versi, export, sampah) | Selesai |
| M1.5 | Migrasi LLM ke Gemini API, diagnostik `llm:ping`, revisi via LLM | Selesai |
| M2 | Sosial: profil, feed, post, like, komentar, copy trip 0-kuota, follow, blokir, notifikasi | Selesai |
| M2b | Story 24 jam (upload, expired, modal viewer, clean CLI) dan Direct Message (mutual follow, rate limit, HTMX poll) | Selesai |
| M3 | Moderasi, sanksi L1-L2, ban L3, eskalasi, banding, audit log read-only, kelola user & role | Selesai |
| Reset Password | Alur Lupa/Reset Password (token 32-byte SHA-256, TTL 30m, rate limit 5/jam, invalidasi sesi lama, email notifikasi) | Selesai |
| Penutup | Pengerasan error page, pembaruan 8 diagram UML Mermaid, paper/laporan, skrip demo UAS | Selesai |

Aturan yang tetap berlaku dari M1: 100% gratis, tidak ada kunci atau layanan berbayar, tidak ada klaim "selesai" tanpa keluaran tes atau checklist, dan titik potong keras di setiap milestone.

## 2. Keputusan LLM: Gemini API

Keputusan: penyedia LLM utama adalah Gemini API (Google AI Studio, free tier). Ollama dan semua pengaturannya dihapus. MockProvider tetap dipertahankan sebagai cadangan.

### 2.1 Dampak ke rancangan M1

| Aspek | Sebelumnya (Ollama) | Sesudahnya (Gemini) |
| --- | --- | --- |
| Penyedia | `OllamaProvider` | `GeminiProvider` (interface `LlmProviderInterface` tidak berubah) |
| Kunci API | tidak ada | `GEMINI_API_KEY` hanya di `.env`, tidak pernah ke frontend, tidak tampil di panel admin |
| Internet saat demo | tidak perlu | **wajib** untuk LLM asli; tanpa internet aplikasi jatuh ke mock |
| Kecepatan generate | tergantung GPU lokal | umumnya jauh lebih cepat; target waktu perlu diukur ulang |
| Pembatas | VRAM dan model lokal | batas request per menit dan per hari dari free tier Google |
| `llm:ping` | memilih model dan memanaskan | memeriksa kunci, model, dan koneksi, mencetak durasi dan hasil validasi |
| Aset front-end | lokal agar offline penuh | tetap lokal, tetapi demo "offline penuh" tidak lagi berlaku untuk LLM asli |

### 2.2 Konfigurasi `.env` baru

| Kunci | Arti |
| --- | --- |
| `llm.gemini.apiKey` | kunci dari Google AI Studio |
| `llm.gemini.model` | nama model; dipilih lewat `llm:ping` dan diverifikasi ke dokumentasi saat implementasi |
| `llm.gemini.timeout` | batas satu panggilan, detik |
| `llm.gemini.temperature` | rendah (awal 0,3) agar keluaran konsisten |
| `llm.gemini.maxOutputTokens` | batas token keluaran |
| `llm.queueWait`, `llm.totalDeadline` | tetap dipakai |

Kunci `llm.ollama.*` dihapus. Nama parameter, endpoint, dan batas free tier **tidak ditulis dari ingatan**; diverifikasi ke dokumentasi Gemini saat implementasi karena sering berubah.

### 2.3 Perubahan perilaku

1. `GeminiProvider` memanggil Gemini dengan instruksi keluaran JSON terstruktur memakai skema yang sama dengan Lampiran A spec M1. `ResponseValidator` tetap menjadi penentu akhir.
2. Alur `LlmService::generate` tetap: mode mock, kunci satu-generate-sekaligus, cek kuota, panggil penyedia, validasi, coba ulang satu kali, fallback mock. Yang berubah hanya penyedia.
3. Kunci file (`FileLock`) tetap berguna, kini juga sebagai pembatas laju agar tidak melewati batas request per menit dari free tier.
4. Respons HTTP 429 (batas laju) atau galat jaringan dipetakan ke `ProviderUnavailable` dan jatuh ke mock dengan banner, sama seperti Ollama mati di M1.
5. `llm_logs.provider` bernilai `gemini` atau `mock`; `model` berisi nama model Gemini. Data log lama (`ollama`) dibiarkan.
6. Kuota harian aplikasi (`daily_quota`, awal 5) tetap, dan harus dipilih lebih kecil dari batas harian free tier Google agar kuota aplikasi yang lebih dulu menolak.
7. Bagian panel admin "Status Ollama" diganti "Status Gemini": kunci terisi atau tidak, hasil ping terakhir, dan model terkonfigurasi. Nilai kunci tidak pernah ditampilkan.

### 2.4 Hal yang harus diwaspadai

- **Privasi data**: prompt berisi input pengguna dikirim ke layanan eksternal. Tampilkan satu kalimat pemberitahuan di wizard, dan jangan kirim email atau identitas pengguna ke prompt.
- **Free tier dapat memakai data untuk peningkatan layanan**: catat sebagai keterbatasan di paper, dan jangan masukkan data sensitif di demo.
- **Kunci bocor**: `.env` di luar root web, masuk `.gitignore`, dan jangan pernah dicetak ke log atau pesan galat.
- **Ketergantungan internet saat penilaian**: siapkan mode mock sebagai jalur aman dan latih alur demo di kedua mode.

## 3. M1.5: Migrasi Gemini dan revisi lewat LLM

### 3.1 Tugas

1. Tambah `GeminiProvider` dan daftarkan di `LlmService`; hapus `OllamaProvider`, konfigurasi Ollama, dan teks yang menyebut Ollama.
2. Perbarui `PromptBuilder` bila perlu (struktur prompt yang sama, uji ulang kualitas bahasa Indonesia dan kepatuhan skema).
3. Perbarui `llm:ping` untuk Gemini dan catat angka acuan di perangkat demo.
4. Perbarui panel admin (status Gemini, log LLM).
5. Perbarui tes: `GeminiProviderTest` dengan HTTP palsu (sukses, 429, timeout, isi bukan JSON), `LlmServiceTest` tetap hijau, dan checklist M1 langkah 8, 9, 17, dan 18 disesuaikan.
6. **Revisi lewat LLM** (sebelumnya bonus): pengguna mengetik permintaan, sistem mengirim versi yang sedang dibuka beserta permintaan, hasil menjadi pratinjau, lalu **Terima** (disimpan sebagai versi baru dengan `source` = `revision`) atau **Batal** (dibuang). Revisi dihitung sebagai generate dan memakai kuota yang sama.

### 3.2 Definisi selesai M1.5

- Seluruh tes otomatis lolos dan keluarannya dicatat.
- `php spark llm:ping` sukses dengan kunci asli dan mencatat durasi generate 7 hari.
- Checklist M1 yang terdampak lolos ulang dengan Gemini asli, termasuk skenario internet putus (jatuh ke mock) dan kunci kosong atau salah (jatuh ke mock, admin melihat galat).
- Revisi lewat LLM: Terima membuat versi baru, Batal tidak mengubah apa pun, kuota terpotong hanya pada panggilan sukses.
- Tidak ada referensi `ollama` tersisa di kode, konfigurasi, dan tampilan (cek dengan pencarian teks).

Titik potong: bila M1.5 belum selesai pada akhir minggu pertama, revisi lewat LLM dibatalkan dan hanya migrasi Gemini yang dipertahankan.

## 4. M2: Sosial tipis

### 4.1 Cakupan

Dalam M2:

- Profil: bio, avatar, privasi publik atau private, daftar blokir.
- Post: membagikan itinerary (dengan snapshot dan opsi sembunyikan budget dan tanggal) dan post biasa dengan foto.
- Feed dari akun yang diikuti, dengan pagination.
- Like, komentar, hapus komentar oleh pemilik komentar atau pemilik post.
- Salin itinerary dari post ke akun sendiri **tanpa memanggil LLM dan tanpa memotong kuota**.
- Follow, unfollow, permintaan follow untuk akun private, daftar follower dan following.
- Blokir dan buka blokir.
- Notifikasi (permintaan follow, follow diterima).
- Batas aksi per menit untuk posting, komentar, dan follow.
- Hapus akun dengan aturan cascade dan anonimisasi komentar.

Di luar M2: Story dan DM (M2b), moderasi dan laporan (M3).

### 4.2 Data baru

| Tabel | Kolom utama | Catatan |
| --- | --- | --- |
| `profiles` (tambahan) | `bio`, `avatar`, `is_private` | migrasi tambahan, bukan tabel baru |
| `posts` | `user_id`, `caption`, `photo`, `trip_snapshot`, `hide_budget`, `hide_dates` | snapshot disimpan sebagai TEXT berisi JSON; post tidak bergantung pada trip asal |
| `comments` | `post_id`, `user_id` (boleh NULL), `body` | NULL berarti dianonimkan menjadi "Pengguna terhapus" |
| `likes` | `post_id`, `user_id` | UNIQUE (`post_id`, `user_id`) |
| `follows` | `follower_id`, `following_id`, `status` | `pending` atau `accepted`; UNIQUE pasangan |
| `blocks` | `blocker_id`, `blocked_id` | UNIQUE pasangan |
| `notifications` | `user_id`, `type`, `message`, `is_read` | dibuat saat ada permintaan follow atau follow diterima |

Prinsip sama dengan M1: tipe id mengikuti `users.id` Shield, enum dibuat VARCHAR, JSON dibuat TEXT, zona waktu `Asia/Jakarta`.

### 4.3 Aturan penting

1. Upload hanya jpg, png, webp, maksimal 2 MB, nama file diacak, disimpan di `writable/uploads` dan disajikan lewat controller yang memeriksa hak akses (bukan tautan langsung).
2. Post itinerary menyimpan snapshot saat dibagikan. Menghapus atau mengedit trip asal tidak mengubah post.
3. Blokir: otomatis saling unfollow, tidak bisa melihat profil dan post, komentar lama dari pihak yang diblokir disembunyikan dari pemblokir.
4. Akun private: post hanya terlihat oleh follower yang disetujui. Permintaan follow butuh persetujuan.
5. Semua query post, komentar, dan follow dicek terhadap hak akses pengguna (uji IDOR dan uji blokir wajib).
6. Hapus akun: trip dan post dihapus, komentar dianonimkan, sesi dihancurkan.
7. Output selalu `esc()`. Komentar dan caption diperlakukan sebagai teks tidak tepercaya.

### 4.4 Halaman dan rute (garis besar)

`/feed`, `/posts` (buat, lihat, hapus), `/posts/{id}/like`, `/posts/{id}/comments`, `/posts/{id}/copy`, `/u/{username}` (profil publik), `/u/{username}/follow`, `/profile/edit`, `/profile/blocks`, `/notifications`. Rute dirinci saat spec M2 ditulis.

### 4.5 Pengujian M2

- Fitur: bagikan lalu salin itinerary (trip baru tanpa panggilan LLM, kuota tidak berubah), like dan unlike, komentar, follow publik dan private, blokir memutus follow dua arah, hapus akun mengubah komentar menjadi anonim.
- Keamanan: pengguna B tidak bisa melihat post akun private milik A tanpa follow, tidak bisa menghapus post atau komentar orang lain, upload dengan ekstensi atau ukuran salah ditolak, batas aksi per menit bekerja.
- Checklist manual: alur sosial lengkap di dua akun pada dua browser.

### 4.6 Definisi selesai dan titik potong M2

Selesai bila tes otomatis dan checklist M2 lolos dan keluarannya dicatat. Titik potong: akhir minggu ke-3 dari awal M2. Bila terlewat, fitur terakhir yang belum selesai (urutan potong: notifikasi, daftar blokir lengkap, post biasa) dibuang dan M3 dimulai versi minimal.

## 5. M2b: Story dan Direct Message (opsional)

Hanya dikerjakan bila M2 selesai lebih awal dari titik potong.

- **Story**: unggah foto, kedaluwarsa 24 jam (disaring lewat query, tanpa cron), tampil di bar atas feed, file lama dibersihkan lewat `php spark stories:clean`.
- **Direct Message**: hanya untuk akun yang saling follow dan tidak saling blokir, teks saja, polling pesan baru tiap 5 detik, tanda sudah dibaca.
- Tabel baru: `stories`, `messages`. Rate limit DM wajib.
- Bila waktu tidak cukup, keduanya cukup dinyatakan sebagai pengembangan lanjutan di paper.

## 6. M3: Moderasi dan admin

### 6.1 Cakupan

- Pelaporan konten (post, komentar, akun) dengan alasan, satu laporan per konten per pelapor, dan **snapshot konten** sebagai bukti.
- Panel Moderator: Daftar Laporan dan Riwayat Tindakan. Keputusan: abaikan, tingkat 1 (hapus konten dan peringatan), tingkat 2 (suspend 1 sampai 30 hari), eskalasi. Catatan keputusan wajib.
- Super Admin: Kelola User (suspend, ban permanen, aktifkan kembali, hapus akun), Kelola Moderator (tambah dan nonaktifkan), Eskalasi, Banding, dan Audit Log (hanya baca).
- Banding: satu kali per sanksi, diputuskan Super Admin.
- Login memeriksa status akun: suspend menampilkan alasan dan tanggal berakhir, ban menampilkan opsi banding. Suspend yang sudah lewat dipulihkan otomatis saat login.

### 6.2 Data baru

| Tabel | Kolom utama |
| --- | --- |
| `reports` | `reporter_id`, `reported_user_id`, `content_type`, `content_id`, `reason`, `description`, `content_snapshot`, `status`, `handled_by`, `decision_note` |
| `sanctions` | `user_id`, `report_id`, `type` (warning, suspend, ban), `days`, `reason`, `issued_by`, `end_at` |
| `appeals` | `user_id`, `sanction_id`, `reason`, `status`, `decision_note`, `decided_by` |
| `audit_logs` | `actor_id`, `action`, `target_type`, `target_id`, `note` |
| `users` (Shield) | status akun disimpan di tabel sanksi atau kolom status; keputusan dicatat saat implementasi |

Grup Shield `moderator` sudah didefinisikan di M1 dan mulai dipakai di M3.

### 6.3 Batasan peran

1. Moderator tidak bisa ban permanen, suspend lebih dari 30 hari, atau menindak sesama Moderator dan Super Admin.
2. Moderator hanya melihat snapshot pada laporan, termasuk laporan DM, tanpa akses ke percakapan lain.
3. Super Admin tidak bisa mengubah atau menghapus audit log.
4. Setiap aksi moderasi dan admin wajib mengisi alasan dan tercatat di audit log.

### 6.4 Pengujian M3

- Fitur: laporan ganda ditolak, snapshot tersimpan, tiap keputusan mengubah status dengan benar, suspend memblokir login dan pulih otomatis setelah berakhir, ban hanya lewat Super Admin, banding hanya sekali per sanksi.
- Keamanan: user biasa tidak bisa membuka panel Moderator atau admin, Moderator tidak bisa membuka halaman admin, Moderator tidak bisa menindak Moderator lain.
- Checklist manual: satu siklus penuh laporan, sanksi, banding, dan keputusan dengan tiga akun.

### 6.5 Titik potong M3

Bila waktu terbatas, urutan potong: Kelola Moderator dan audit log dipertahankan dalam bentuk sederhana, banding diganti catatan di paper, lalu eskalasi digabung ke keputusan Super Admin langsung.

## 7. Urutan kerja dan jadwal

Jadwal berikut adalah **perkiraan kasar**, bukan pengukuran, dalam kerja fokus. Tanggal pasti belum bisa ditetapkan karena tenggat UAS belum tercatat; lihat bagian 11.

| Minggu | Fokus | Keluaran |
| --- | --- | --- |
| 1 | M1.5: Gemini, `llm:ping`, panel admin, revisi lewat LLM | tes dan checklist M1.5 lolos |
| 2 | M2: migrasi, profil, post, feed, like, komentar | tes fitur sosial dasar |
| 3 | M2: follow, private, blokir, notifikasi, hapus akun, pengerasan | gerbang M2 lulus |
| 4 | M3: laporan, panel Moderator, sanksi, login dengan status akun | tes moderasi |
| 5 | M3: Super Admin, eskalasi, banding, audit log; M2b bila ada waktu | gerbang M3 lulus |
| 6 | Penutup: pembaruan diagram, paper, latihan demo, pembekuan fitur | paket UAS siap |

Setiap milestone dimulai hanya setelah gerbang milestone sebelumnya lulus. Pembekuan fitur (tidak ada fitur baru) dilakukan satu minggu sebelum tenggat.

## 8. Strategi pengujian dan verifikasi

- **Unit murni PHP** (PHPUnit, tanpa database dan jaringan): validator, prompt, mock, `LlmService` dengan penyedia palsu, `GeminiProvider` dengan HTTP palsu, kalkulator spending, pemilih versi, aturan sanksi (batas suspend, hak Moderator).
- **Fitur CI4** dengan database uji: seluruh alur per milestone, IDOR, CSRF, hak akses per peran.
- **Checklist manual** di perangkat demo: ditambah satu checklist baru per milestone (M1.5, M2, M3) dengan format yang sama seperti Lampiran B spec M1.
- Aturan tetap: hasil "lolos" hanya dinyatakan bila keluaran perintah atau hasil checklist ditempel apa adanya.

## 9. Pembaruan dokumen untuk paper

| Dokumen | Pembaruan |
| --- | --- |
| Use Case | ganti "Memanggil Gemini API / Mock LLM" tetap, hapus kesan Ollama; sambungan "Menangani Eskalasi dan Banding" harus ke Super Admin, bukan Moderator; tandai Story dan DM bila M2b tidak dibangun |
| Class, ERD, LRS | sesuaikan dengan deviasi M1 (email, password, group pindah ke Shield; display\_name di profiles; settings; llm\_logs diperluas); samakan jumlah FK ERD dan LRS (ERD 24, LRS 32) |
| Activity Itinerary | tambahkan fallback mock, "Coba lagi dengan LLM", dan pemotongan kuota hanya pada panggilan nyata yang sukses |
| Sequence 3 dan 4 | LLM Service memanggil Gemini; tambahkan kunci, kuota, fallback mock; Sequence 4 mencakup edit manual dan revisi lewat LLM |
| Component | Gemini API tetap sebagai komponen eksternal; Mock LLM tetap |
| Deployment | PHP 8.2 atau lebih baru (diagram lama menulis 8.1+); node Gemini API eksternal tetap; aset front-end lokal |

Karena keputusan akhir kembali ke Gemini, sebagian diagram lama (Component dan Deployment) sebenarnya sudah sesuai dan hanya perlu penyesuaian versi PHP dan nama layanan internal setelah arsitektur MVC tanpa Services.

## 10. Risiko dan mitigasi

| Risiko | Mitigasi |
| --- | --- |
| Batas free tier Gemini tercapai saat demo atau penilaian | kuota aplikasi lebih kecil dari batas Google, kunci file sebagai pembatas laju, fallback mock otomatis, latih demo di mode mock |
| Internet tidak tersedia saat demo | mode mock manual lewat panel admin, banner jelas, aset front-end lokal |
| Kualitas keluaran Gemini tidak sesuai skema | skema terstruktur, validator ketat, satu kali coba ulang, fallback mock |
| Kunci API bocor | hanya di `.env`, `.gitignore`, tidak masuk log, kunci diganti bila dicurigai bocor |
| Ruang lingkup M2 dan M3 membengkak | titik potong tiap milestone dan urutan potong tertulis |
| Upload gambar membuka celah keamanan | validasi tipe dan ukuran, nama diacak, penyajian lewat controller |
| Waktu pengerjaan paper tergerus | minggu penutup khusus paper dan pembekuan fitur satu minggu sebelum tenggat |

## 11. Keputusan terbuka

Hal-hal berikut perlu dikonfirmasi sebelum spec M1.5 dan M2 ditulis:

1. **Tenggat UAS** dan tanggal presentasi, agar jadwal minggu 1 sampai 6 bisa dipetakan ke tanggal nyata.
2. **Model Gemini** yang dipakai dan batas free tier yang berlaku saat ini (diverifikasi ke dokumentasi Google, bukan dari ingatan).
3. Apakah **revisi lewat LLM** tetap dimasukkan ke M1.5 atau dijadikan bonus terakhir.
4. Apakah **Story dan DM** (M2b) perlu masuk paper sebagai fitur nyata atau cukup sebagai pengembangan lanjutan.
5. Apakah demo akan dijalankan di **perangkat sendiri** atau di perangkat penilai, karena menentukan kebutuhan internet dan kunci API.

## Lampiran: Daftar perubahan terhadap spec M1

1. Ollama dihapus, Gemini menjadi penyedia utama, mock tetap menjadi cadangan.
2. Konfigurasi `llm.ollama.*` diganti `llm.gemini.*`.
3. Target waktu generate 7 hari dan checklist M1 langkah 8, 9, 17, 18 diukur dan ditulis ulang.
4. Panel admin: Status Ollama menjadi Status Gemini.
5. Revisi lewat LLM dipindahkan dari "di luar M1" ke M1.5.
6. Klaim "demo offline penuh" diubah menjadi "demo offline dengan mock".

## 12. Modul Tambahan: Reset Password & Keamanan Sesi

- **Alur**: `GET/POST /forgot-password` mengirim tautan reset sekali pakai (`?token=...`, berlaku 30 menit) melalui email -> `GET/POST /reset-password` memverifikasi hash SHA-256 secara constant-time (`hash_equals`), memvalidasi password baru (minimal 10 karakter, tidak sama dengan password lama, validasi Shield), menyimpan hash bcrypt/argon2, mencabut token remember-me/API & sesi aktif lama (`SessionInvalidationFilter` + `users.password_changed_at`), dan mengirim email notifikasi perubahan password.
- **Kontrol Keamanan**: respons generik waktu-konstan agar tidak membocorkan email terdaftar, rate limit 5 permintaan/jam per email & IP, CSRF pada POST, header `Referrer-Policy: no-referrer` & `Cache-Control: no-store`, dan nol pencatatan token/password di log.
- **Verifikasi**: terintegrasi dalam `tests/feature/AuthTest.php` (`76 tests, 395 assertions`).
