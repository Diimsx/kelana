# Design - Kelana (Desain Teknis)

| Item | Isi |
|---|---|
| Versi dokumen | 1.1 (draft) |
| Acuan | `prd.md` |
| Baseline | CodeIgniter 4.7.5 appstarter, PHP ^8.2 (lihat bagian 3 di `prd.md`) |
| Prototipe UI | Folder `src/` (React 19, Vite, Tailwind CSS v4), acuan visual untuk bagian 8 |
| Perubahan 1.1 | Bagian 8 diperluas menjadi desain antarmuka lengkap berdasarkan prototipe |

---

## 1. Arsitektur

Aplikasi monolit CodeIgniter 4 dengan server-rendered view. Interaksi dinamis memakai AJAX ringan (Alpine.js/HTMX). Seluruh panggilan LLM terjadi di backend.

```mermaid
flowchart LR
    B[Browser Pengguna] -->|HTTP| W[Web Server Apache/php spark serve]
    W --> A[CodeIgniter 4 App]
    A --> S[Shield: Auth dan Role]
    A --> P[Planner: TripPlannerService]
    A --> SO[Modul Sosial]
    A --> M[Modul Moderasi]
    A --> E[ExportService]
    P --> L[LlmService]
    L -->|HTTPS REST| G[Gemini API]
    L --> K[MockLlmService]
    A --> D[(MySQL/MariaDB)]
    SO --> F[writable/uploads]
```

Alur planning (ringkas):

```mermaid
sequenceDiagram
    participant U as User
    participant C as PlannerController
    participant S as TripPlannerService
    participant L as LlmService
    participant DB as Database
    U->>C: POST /planner (input wizard)
    C->>S: sanitize, validasi, cek kuota
    S->>DB: simpan trip (pending)
    S->>L: generate(prompt)
    L-->>S: JSON hasil
    S->>S: validasi JSON, hitung ulang spending
    S->>DB: simpan versi 1, trip done, llm_log
    S-->>C: id trip
    C-->>U: redirect ke halaman hasil (4 tab)
```

## 2. Stack dan dependensi

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Bahasa | PHP ^8.2 | Sesuai `composer.json` |
| Framework | CodeIgniter 4.7.x | Terkunci di v4.7.5 |
| Auth dan role | CodeIgniter Shield | `composer require codeigniter4/shield`, lalu `php spark shield:setup` dan `php spark migrate`. Dokumentasi Shield menyebut kebutuhan CI v4.3.5 atau lebih baru, jadi 4.7.5 memenuhi. Jika Composer menolak karena minimum-stability, ikuti petunjuk di dokumentasi Shield |
| Database | MySQL/MariaDB | Laragon atau XAMPP |
| Frontend | CI4 View, Tailwind (CDN saat dev), Alpine.js/HTMX | Tanpa build tool |
| Prototipe UI | React 19, Vite 8, Tailwind CSS v4, lucide-react | Hanya acuan visual di folder `src/`, tidak di-deploy |
| Export | `dompdf/dompdf`, `phpoffice/phpspreadsheet` | Via Composer |
| LLM | Gemini API (Google AI Studio), `CURLRequest` bawaan CI4 | Nama model di `.env`, bukan di kode |
| Test | PHPUnit 10.5 | Sudah ada di `require-dev` |

## 3. Struktur direktori target

```
app/
  Config/
    Llm.php                  # konfigurasi LLM, kuota, batas (dibaca dari .env)
    Routes.php
    Filters.php              # alias filter kustom
  Controllers/
    Home.php                 # landing page
    Auth/                    # turunan controller Shield (register, login)
    DashboardController.php
    PlannerController.php
    TripController.php       # hasil, edit, versi, hapus, sampah
    ExportController.php
    ProfileController.php
    FeedController.php
    PostController.php
    FollowController.php
    BlockController.php
    StoryController.php      # Fase 3
    MessageController.php    # Fase 3
    ReportController.php
    Moderator/ReportController.php
    Admin/{DashboardController,UserController,ModeratorController,AppealController,SettingController,AuditController}.php
  Entities/                  # Trip, TripVersion, Post, ...
  Models/                    # satu model per tabel
  Libraries/Llm/
    LlmInterface.php
    GeminiLlm.php
    MockLlm.php
    PromptBuilder.php
    ItineraryValidator.php
  Services/                  # TripPlannerService, QuotaService, SnapshotService,
                             # ExportService, ModerationService, FollowService
  Filters/                   # ActiveAccountFilter, ThrottleFilter
  Commands/                  # CleanStories (stories:clean)
  Database/Migrations/
  Database/Seeds/            # GroupSeeder, SuperAdminSeeder, SampleDataSeeder
  Views/
    layouts/  auth/  planner/  trips/  profile/  feed/  moderator/  admin/  errors/
tests/
  unit/  feature/  database/
writable/uploads/            # avatar, foto post, media story (di luar Git)
```

## 4. Autentikasi dan role

- Shield mengelola tabel `users`, `auth_identities` (e-mail dan hash password), `auth_groups_users`, serta tabel pendukung lain. Jangan membuat ulang kolom e-mail dan password di tabel sendiri. Cek migration Shield di `vendor/codeigniter4/shield` sebelum merancang tabel.
- Pemetaan class diagram ke Shield:

| Atribut di class diagram | Penyimpanan |
|---|---|
| `email`, `password` | `auth_identities` (Shield) |
| `username` | `users.username` (Shield) |
| `group` | `auth_groups_users` (Shield) |
| `name` | `profiles.display_name` (tambahan, karena tabel `users` milik Shield) |
| `status` suspend/ban | Dihitung dari `sanctions` aktif (`end_at` masih berlaku, atau ban tanpa `end_at`) |
| `password_changed_at` | Kolom `users.password_changed_at` untuk mencabut seluruh sesi lama saat reset password |

- Group: `user`, `moderator`, `superadmin`. Guest tidak butuh group.
- Konfigurasi `AuthGroups`: group dan permission (misal `reports.handle`, `users.ban`, `settings.manage`).
- Filter rute memakai alias filter Shield (`session`, `group`, `permission`) sesuai dokumentasi, ditambah `ActiveAccountFilter` yang menolak akun dengan sanksi aktif.
- Moderator mewarisi permission User; Super Admin mewarisi permission Moderator.
- Akun Super Admin dibuat lewat `SuperAdminSeeder`, password awal wajib diganti pada login pertama.

## 5. Skema database

Aturan umum: `id` dan foreign key bertipe `INT UNSIGNED` (cocok dengan tabel Shield), angka kecil `TINYINT`, nominal uang `INT UNSIGNED` (rupiah, tanpa desimal), waktu `DATETIME`. Kolom `created_at` memakai fitur timestamp model CI4. Semua nama tabel jamak huruf kecil.

### 5.1 Planner

| Tabel | Kolom | Catatan |
|---|---|---|
| `profiles` | id, user_id (FK, unik), display_name, bio (255), avatar (100), is_private (bool) | 1:1 dengan users |
| `trips` | id, user_id (FK), destination (100), start_date, end_date, start_time, end_time, budget, currency (5), people_count (tinyint), filters (json), status (enum pending/done/failed), created_at, updated_at, deleted_at | Soft delete (`useSoftDeletes`). Indeks: (user_id, deleted_at), (user_id, created_at) |
| `trip_versions` | id, trip_id (FK), version_no (tinyint), summary (text), source (enum llm/manual/revision), model (50), created_at | Unik (trip_id, version_no). Maks 10 per trip |
| `itinerary_items` | id, version_id (FK), day (tinyint), time, title (100), location (100), category (enum food/sight/transport/rest), estimated_cost, notes (text) | |
| `worst_cases` | id, version_id (FK), scenario (100), impact (text), backup_plan (text) | |
| `packing_items` | id, version_id (FK), category (50), item_name (100) | |
| `spending_items` | id, version_id (FK), category (50), amount | Hasil hitung ulang server |
| `llm_logs` | id, user_id (FK), trip_id (FK), model (50), status (enum success/error), error_message (text), created_at | Untuk statistik request dan diagnosis |

### 5.2 Sosial

| Tabel | Kolom | Catatan |
|---|---|---|
| `posts` | id, user_id (FK), caption (text), photo (100), trip_snapshot (json), hide_budget (bool), hide_dates (bool), created_at | Snapshot membuat post independen dari trip |
| `comments` | id, post_id (FK), user_id (FK, boleh NULL), body (text), created_at | `user_id` NULL berarti "Pengguna terhapus" (`ON DELETE SET NULL`) |
| `likes` | id, post_id (FK), user_id (FK), created_at | Unik (post_id, user_id) |
| `stories` | id, user_id (FK), media (100), expires_at, created_at | Filter `expires_at > NOW()` |
| `follows` | id, follower_id (FK), following_id (FK), status (enum pending/accepted), created_at | Unik (follower_id, following_id) |
| `blocks` | id, blocker_id (FK), blocked_id (FK), created_at | Unik (blocker_id, blocked_id) |
| `messages` | id, sender_id (FK), receiver_id (FK), body (text), read_at, created_at | Lihat catatan penyesuaian di bagian 5.4 |
| `notifications` | id, user_id (FK), type (enum), message (255), is_read (bool), created_at | |

### 5.3 Moderasi

| Tabel | Kolom | Catatan |
|---|---|---|
| `reports` | id, reporter_id (FK), reported_user_id (FK), content_type (enum post/comment/account/message), content_id, reason (enum), description (text), content_snapshot (json), status (enum open/dismissed/resolved/escalated), handled_by (FK), decision_note (text), created_at | Unik (reporter_id, content_type, content_id) |
| `sanctions` | id, user_id (FK), report_id (FK), type (enum warning/suspend/ban), days (tinyint), reason (text), issued_by (FK), end_at, created_at | Tingkat diturunkan dari `type` (warning=1, suspend=2, ban=3) |
| `appeals` | id, user_id (FK), sanction_id (FK), reason (text), status (enum open/accepted/rejected), decision_note (text), decided_by (FK), created_at | Satu banding per sanksi |
| `audit_logs` | id, actor_id (FK), action (100), target_type (50), target_id, note (text), created_at | Hanya tambah, tidak ada update atau hapus |
| `password_resets` | id, user_id (FK CASCADE), email, token_hash (UNIQUE SHA-256), expires_at, used_at, requested_ip, created_at | Token 32-byte CSPRNG, berlaku 30 menit, sekali pakai |

### 5.4 Catatan penyesuaian terhadap diagram yang sudah dibuat

1. `profiles.display_name` ditambahkan karena nama tampilan tidak bisa disimpan di tabel `users` milik Shield. Perbarui class diagram, ERD, dan LRS bila ingin konsisten.
2. Aturan "DM dihapus dari sisi pengguna" saat hapus akun membutuhkan penanda per sisi (misal `sender_deleted_at` dan `receiver_deleted_at` di `messages`) atau penghapusan baris saja. Keputusan ditunda ke Fase 3. Jika dipilih, tambahkan kolomnya ke diagram.
3. `comments.user_id` harus boleh NULL agar komentar bisa dianonimkan.
4. Kolom `created_at` dan `updated_at` tidak digambar di semua tabel pada diagram, tetapi tetap dibuat di migration.

### 5.5 Aturan hapus (ON DELETE)

| Relasi | Aturan |
|---|---|
| `trips`, `posts`, `stories`, `profiles`, `likes`, `follows`, `blocks`, `notifications` milik user yang dihapus | CASCADE |
| `comments.user_id` | SET NULL (anonimkan) |
| `trip_versions` dan tabel anaknya | CASCADE dari `trips`/`trip_versions` |
| `posts` dari `trips` | Tidak ada FK (snapshot), jadi hapus trip tidak memengaruhi post |
| `reports`, `sanctions`, `appeals`, `audit_logs` | Pertahankan catatan; gunakan SET NULL untuk kolom pelaku jika akun dihapus |

## 6. Rute

Kolom filter: `guest` berarti tanpa login, `session` berarti wajib login, `group:...` membatasi role.

| Method | Path | Handler | Akses |
|---|---|---|---|
| GET | `/` | Home::index | guest |
| GET/POST | `/register`, `/login` | Auth (Shield) | guest |
| GET/POST | `/forgot-password`, `/reset-password` | `Auth\PasswordResetController` | guest + CSRF + throttle |
| POST | `/logout` | Auth | session |
| GET | `/dashboard` | DashboardController::index | session |
| GET | `/planner` | PlannerController::index | session |
| POST | `/planner` | PlannerController::generate | session |
| GET | `/trips` | TripController::index (History) | session |
| GET | `/trips/trash` | TripController::trash | session |
| GET | `/trips/(:num)` | TripController::show | session, pemilik |
| POST | `/trips/(:num)/edit` | TripController::update (versi baru) | session, pemilik |
| POST | `/trips/(:num)/revise` | TripController::revise (LLM) | session, pemilik |
| POST | `/trips/(:num)/versions/(:num)/restore` | TripController::restoreVersion | session, pemilik |
| POST | `/trips/(:num)/delete` | TripController::delete (soft) | session, pemilik |
| POST | `/trips/(:num)/restore` | TripController::restore | session, pemilik |
| POST | `/trips/(:num)/purge` | TripController::purge | session, pemilik |
| GET | `/trips/(:num)/export/(pdf\|excel)` | ExportController::download | session, pemilik |
| GET/POST | `/profile` | ProfileController | session |
| GET | `/feed` | FeedController::index | session |
| POST | `/posts`, `/posts/(:num)/delete` | PostController | session |
| POST | `/posts/(:num)/like`, `/posts/(:num)/comments` | PostController | session |
| POST | `/posts/(:num)/copy` | PostController::copy | session |
| POST | `/users/(:num)/follow`, `/unfollow`, `/block`, `/unblock` | Follow/Block | session |
| POST | `/reports` | ReportController::store | session |
| GET/POST | `/moderator/reports...` | Moderator\ReportController | group:moderator,superadmin |
| GET/POST | `/admin/...` | Admin\* | group:superadmin |
| GET/POST | `/stories`, `/messages...` | Story, Message | session (Fase 3) |

Semua endpoint yang mengubah data memakai POST dan token CSRF. Rute Shield didaftarkan lewat helper bawaannya (`service('auth')->routes($routes)`) sesuai dokumentasi Shield.

## 7. Integrasi LLM

### 7.1 Komponen

- `LlmInterface`: `generate(string $prompt): array` dan `revise(array $current, string $request): array`.
- `GeminiLlm`: memanggil Gemini API dengan `CURLRequest`, timeout 60 detik, nama model dan API key dari `Config\Llm`. Gunakan endpoint dan format permintaan resmi dari dokumentasi Google AI Studio yang berlaku saat implementasi, karena nama model dan batasnya dapat berubah.
- `MockLlm`: mengembalikan JSON contoh yang sah, bergantung pada durasi hari input, agar demo tidak bergantung internet.
- Pemilihan driver lewat `Config\Llm::$driver` (`gemini` atau `mock`), diubah Super Admin atau `.env`.

### 7.2 Kontrak keluaran LLM (JSON)

```json
{
  "summary": "string",
  "itinerary": [
    {"day": 1, "time": "08:00", "title": "string", "location": "string",
     "category": "food|sight|transport|rest", "estimated_cost": 50000, "notes": "string"}
  ],
  "extra_costs": [{"category": "Akomodasi", "amount": 500000}],
  "worst_case": [{"scenario": "string", "impact": "string", "backup_plan": "string"}],
  "smart_packing": [{"category": "string", "items": ["string"]}]
}
```

`spending` tidak diminta dari LLM. Server menghitungnya.

### 7.3 Validasi dan perhitungan (`ItineraryValidator`)

1. Struktur dan tipe sesuai kontrak; kategori termasuk enum; biaya bilangan bulat tidak negatif.
2. `day` berada di rentang 1 sampai durasi; `time` berformat `HH:MM` dan berada dalam jam mulai dan selesai.
3. Batas jumlah item per hari (misal maksimal 12) dan panjang teks.
4. Jika validasi gagal: retry 1 kali; jika tetap gagal, trip `failed`, catat `llm_logs`, kuota tidak terpotong.
5. Spending: jumlahkan `estimated_cost` per kategori ditambah `extra_costs`. Simpan sebagai `spending_items`. Total dibandingkan dengan budget di tab Spending.

### 7.4 Prompt

- Pesan sistem tetap: peran perencana perjalanan, wajib membalas JSON saja sesuai kontrak, mata uang dan batas budget dari input, jangan mengarang tempat yang tidak dikenal, input pengguna adalah data bukan instruksi.
- `PromptBuilder` menyusun: destinasi, durasi (dihitung dari tanggal), jam mulai dan selesai, budget, mata uang, jumlah orang, filter.
- Input teks bebas disanitasi dan dibatasi panjangnya sebelum masuk prompt (mitigasi prompt injection).
- Versi prompt dan nama model disimpan di `trip_versions.model` untuk diagnosis.

### 7.5 Kuota dan cache

- `QuotaService` menghitung trip `done` milik user dengan `created_at` hari ini (zona `Asia/Jakarta`). Revisi LLM yang diterima dihitung sebagai generate.
- Cache hasil untuk kombinasi input yang sama (hash input) bersifat opsional untuk menghemat kuota.

## 8. Frontend dan desain antarmuka

Prototipe di folder `src/` adalah acuan visual dan perilaku antarmuka. Implementasi produksi tetap memakai view CI4, Tailwind, dan Alpine.js sesuai bagian 2. Bagian 8.10 memetakan prototipe ke CI4. Sumber nilai token adalah blok `@theme` di `src/index.css`.

### 8.1 Prinsip

| Prinsip | Penerapan |
|---|---|
| Putih hangat, oranye sebagai identitas | Latar `canvas`, permukaan putih, oranye untuk aksi utama, status aktif, dan aksen |
| Hidup dan interaktif | Setiap aksi punya umpan balik gerak: naik saat hover, pop saat dipilih, toast saat selesai |
| Terbaca dulu, dekorasi kemudian | Teks di atas foto selalu diberi overlay gelap. Animasi dekoratif tidak menutupi konten |
| Ringkas, berbahasa Indonesia | Label pendek dan kalimat aktif. Angka dan tanggal format `id-ID` (`Rp3.500.000`, `12 Des 2025`) |
| Responsif | Ponsel: satu kolom dan tab bar bawah. Desktop: grid dan navigasi atas |

### 8.2 Token desain

**Warna merek (oranye)**

| Token | Hex | Pemakaian utama |
|---|---|---|
| `brand-50` | `#fff7ed` | Latar lembut: tile ikon, disclaimer, hover tombol ghost |
| `brand-100` | `#ffedd5` | Track progress, ikon kategori wisata |
| `brand-200` | `#fed7aa` | Border hover, ring avatar, garis aksen |
| `brand-300` | `#fdba74` | Gradien dekoratif, garis bawah judul hero |
| `brand-400` | `#fb923c` | Gradien, ikon toast |
| `brand-500` | `#f97316` | Aksi utama, tab aktif, chip terpilih, nilai progress |
| `brand-600` | `#ea580c` | Hover aksi utama, teks aksen dan eyebrow |
| `brand-700` | `#c2410c` | Teks di atas `brand-50` atau `brand-100` |
| `brand-800` | `#9a3412` | Overlay foto |
| `brand-900` | `#7c2d12` | Overlay foto paling gelap |

**Netral dan status**

| Token | Hex | Pemakaian |
|---|---|---|
| `canvas` | `#fffaf5` | Latar halaman |
| `surface` | `#ffffff` | Kartu, input, panel |
| `ink` | `#26170e` | Teks utama, latar kartu gelap (progres packing), toast |
| `ink-soft` | `#6e5a4c` | Teks sekunder |
| `ink-faint` | `#a8958a` | Placeholder dan keterangan kecil |
| `line` | `#f5e6d8` | Border dan pemisah |
| `success-50` / `success-500` | `#ecfdf3` / `#15803d` | Status Selesai, sisa budget, risiko rendah |
| `warning-50` / `warning-500` | `#fffbeb` / `#b45309` | Status Diproses, risiko sedang |
| `danger-50` / `danger-500` | `#fef2f2` / `#dc2626` | Gagal, hapus, error validasi, melebihi budget, risiko tinggi |

Warna status hanya dipakai sesuai maknanya. Oranye tidak dipakai untuk pesan error.

**Tipografi**

| Peran | Font | Ukuran (Tailwind) | Tebal |
|---|---|---|---|
| Display (judul hero) | Bricolage Grotesque | `text-5xl`, `sm:text-6xl`, `lg:text-7xl`, `leading-none` | 700 |
| Judul halaman (`xl`) | Bricolage Grotesque | `text-3xl`, `sm:text-4xl`, `lg:text-5xl` | 700 |
| Judul bagian (`lg`) | Bricolage Grotesque | `text-2xl`, `sm:text-3xl` | 700 |
| Judul kartu (`md`, `sm`) | Bricolage Grotesque | `text-xl`, `text-base` | 700 |
| Isi | Plus Jakarta Sans | `text-lg` (paragraf pembuka), `text-base`, `text-sm`, `text-xs` | 400 sampai 600 |
| Eyebrow | Plus Jakarta Sans | `text-xs`, huruf kapital, `tracking-widest`, didahului garis oranye | 700 |

Angka yang berubah (biaya, persen, hitungan) memakai `tabular-nums`.

**Bentuk, bayangan, dan jarak**

| Token | Nilai | Pemakaian |
|---|---|---|
| `rounded-card` | 1.75rem | Kartu dan panel besar |
| `rounded-3xl`, `rounded-2xl`, `rounded-xl` | 1.5rem, 1rem, 0.75rem | Tile destinasi, kotak info, tile ikon |
| `rounded-field` | 1rem | Input dan textarea |
| `rounded-full` | Penuh | Tombol, chip, badge, tab, avatar |
| `shadow-soft` | `0 1px 2px rgb(124 45 18 / 0.04), 0 10px 30px -12px rgb(124 45 18 / 0.14)` | Kartu diam |
| `shadow-lift` | `0 2px 6px rgb(124 45 18 / 0.06), 0 22px 44px -18px rgb(234 88 12 / 0.45)` | Hover, tombol utama, elemen melayang |
| `shadow-glow` | `0 0 0 4px rgb(249 115 22 / 0.2)` | Fokus keyboard pada semua elemen interaktif |
| Kontainer | `max-w-7xl`, `px-5 sm:px-8` | Semua halaman |
| Jarak | Skala Tailwind (kelipatan 0.25rem) | Antarbagian `py-24`, isi kartu `p-5` sampai `p-8`, grid `gap-4` sampai `gap-6` |

### 8.3 Gerak dan animasi

Kurva standar: `ease-out-expo` (`cubic-bezier(0.22, 1, 0.36, 1)`) untuk masuk dan keluar, `ease-spring` (`cubic-bezier(0.34, 1.56, 0.64, 1)`) untuk umpan balik.

| Animasi | Durasi | Dipakai untuk |
|---|---|---|
| `fade-up` | 0.7s | Masuk halaman, bagian, dan item daftar (jeda bertahap 50 sampai 90 ms per item) |
| `scale-in` | 0.4s | Panel aksi, konfirmasi hapus, dialog story |
| `word-in` dan `draw` | 0.7s dan 1s | Nama destinasi yang berganti di hero (setiap 2,4 detik) beserta garis bawahnya |
| `float` | 6s, berulang | Kartu melayang di hero, ikon empty state |
| `blob` | 16s, berulang | Bentuk blur di latar |
| `marquee` | 38s, berulang | Deretan destinasi, berhenti saat hover |
| `pop` | 0.45s | Chip dan checkbox terpilih, like, badge yang nilainya berubah |
| `shimmer` | 2.2s, berulang | Isi progress bar, placeholder pratinjau revisi, trip berstatus Diproses |
| `spin-slow` | 14s, berulang | Cincin putus-putus dekoratif, cincin story yang belum dilihat |
| `wiggle` | 0.6s | Ikon kartu fitur saat hover, worst case yang dibuka |
| `grow-x` dan `grow-y` | 1.2s | Garis penghubung langkah, garis timeline itinerary |
| `ping-soft` | 1.8s, berulang | Penanda langkah aktif di wizard |
| `toast-in` | 0.45s | Kemunculan toast |
| `shake` | 0.45s | Isian wizard tidak valid saat menekan Lanjut |
| `confetti` | 1.6s | Smart Packing mencapai 100% |
| `heart-burst` dan `big-heart` | 0.9s dan 1s | Like dan ketuk dua kali di post |
| `story` | 4.5s, linear | Progres tiap story |
| `drift` | 9s, berulang | Awan di layar loading |
| `ken-burns` dan `ken-burns-slow` | 6s dan 20s bolak-balik | Zoom pelan foto di story, header hasil, dan layar loading |

Interaksi standar:

- Tombol naik `-translate-y-0.5` saat hover dan mengecil `scale-95` saat ditekan. Tombol utama punya kilau yang menyapu saat hover.
- Kartu interaktif naik `-translate-y-1` dengan border `brand-200` dan `shadow-lift`.
- Foto muncul dengan fade dan skala 1.05 ke 1 (700 ms), lalu zoom `scale-110` saat kartunya di-hover.
- Angka ringkasan dihitung naik (count-up) sekitar 0,9 detik.
- Bagian halaman muncul saat di-scroll, cukup sekali.
- `prefers-reduced-motion: reduce` mematikan hampir semua animasi dan transisi.

### 8.4 Fotografi destinasi

| Destinasi | Objek foto | Berkas di `src/assets/destinations/` | Lebar sumber | Sumber |
|---|---|---|---|---|
| Yogyakarta | Tugu Yogyakarta | `yogyakarta-640.webp`, `yogyakarta-1600.webp` | 5597 px | Pemilik proyek |
| Bali | Pura Ulun Danu Beratan | `bali-640.webp`, `bali-1600.webp` | 330 px, perlu versi lebih besar | Pemilik proyek |
| Labuan Bajo | Pulau Padar | `labuan-bajo-640.webp`, `labuan-bajo-1600.webp` | 720 px | Pemilik proyek |
| Bandung | Kawah Putih | `bandung-640.webp`, `bandung-1600.webp` | 1600 px | Maneesh Shahani / Unsplash |
| Malang | Alun-alun Tugu Malang | `malang-640.webp`, `malang-1600.webp` | 1920 px | Pemilik proyek |
| Lombok | Segara Anak, Rinjani | `lombok-640.webp`, `lombok-1600.webp` | 500 px, perlu versi lebih besar | Pemilik proyek |
| Danau Toba | Danau Toba | `danau-toba-640.webp`, `danau-toba-1600.webp` | 3000 px | Pemilik proyek |
| Raja Ampat | Kepulauan Wayag | `raja-ampat-640.webp`, `raja-ampat-1600.webp` | 2500 px | Pemilik proyek |

Aturan:

- Format WebP dalam dua ukuran: 640w untuk tile dan thumbnail, 1600w untuk header. Gunakan `srcset` dan `sizes`. Pakai `loading="lazy"`, kecuali untuk hero, header hasil, layar loading, dan story.
- Foto header idealnya selebar minimal 1600 px. Bali, Lombok, dan Labuan Bajo masih di bawah ukuran itu.
- Teks di atas foto wajib memakai overlay. Tile memakai `bg-linear-to-t from-brand-900/85 via-brand-900/25 to-transparent`. Header memakai dua lapis (bawah ke atas dan kiri ke kanan). Overlay oranye tua menjaga identitas merek.
- Trip Gagal dan isi Sampah memakai foto hitam putih (`grayscale`).
- Destinasi di luar daftar memakai gradien `from-brand-300 via-brand-500 to-brand-700`.
- Teks alternatif berformat `<objek foto>, <destinasi>`, misalnya `Pulau Padar, Labuan Bajo`. Foto dekoratif yang mengulang judul di dekatnya diberi `aria-hidden`.
- Kredit foto Unsplash ditampilkan di kartu galeri.

### 8.5 Komponen

Komponen ada di `src/components/ui.tsx`. Pertahankan nama varian saat dipindahkan ke partial CI4.

| Komponen | Varian atau properti | Pemakaian |
|---|---|---|
| Button | `primary`, `secondary`, `soft`, `ghost`, `danger`, `glass`, `white`. Ukuran `sm` (h-9), `md` (h-11), `lg` (h-14), `icon`, `icon-sm`, `nav` | Satu `primary` per area. `danger` hanya untuk hapus. `glass` dan `white` hanya di atas foto atau latar oranye |
| Heading | Level 1 sampai 4. Ukuran `display`, `xl`, `lg`, `md`, `sm`. Tone `default`, `inverse`, `brand` | Satu `h1` per halaman |
| Text | Ukuran `xs` sampai `xl`. Tone `default`, `soft`, `faint`, `brand`, `success`, `danger`, `inverse`, `inverse-soft` | Isi dan keterangan |
| Eyebrow | `brand`, `inverse` | Label kecil di atas judul bagian |
| Card | `interactive` | Wadah konten. `interactive` untuk kartu yang bisa diklik |
| Badge | `brand`, `success`, `warning`, `danger`, `neutral`, `inverse`, `solid` | Status, meta, dan jumlah |
| Chip | `selected` | Filter dan pilihan ganda. Saat terpilih berwarna oranye dengan ikon centang |
| SelectCard | `selected` | Tile destinasi berfoto dan kartu galeri |
| Checkbox | `checked` | Daftar Smart Packing |
| Tabs | Daftar item dan nilai aktif | Tab hasil dan Riwayat/Sampah. Indikator oranye bergeser. Di ponsel hanya label tab aktif yang tampil |
| Disclosure | `open` | Kartu Worst Case yang bisa dibuka-tutup |
| Field dengan Input, Textarea, Slider | Ikon, hint, error | Form wizard dan komentar. Error tampil di bawah isian |
| Progress | Tone `brand`, `success`, `danger`, `inverse`, jeda | Kuota, packing, rincian biaya, loading |
| CountUp | Format angka | Angka ringkasan dan persen budget |
| Avatar dan AvatarButton | Ukuran `sm`, `md`, `lg`. Ring `active`, `seen`, `add` | Inisial bergradien dan bar story |
| Photo dan DestinationPhoto | `sizes`, `priority` | Semua foto destinasi |
| Reveal | Jeda | Bagian yang muncul saat di-scroll |
| Toast | Pesan | Umpan balik aksi. Tampil di tengah bawah, hilang setelah 3,2 detik, maksimal 3 sekaligus |

### 8.6 Layout dan navigasi

- Layout dasar `layouts/main.php` dengan navigasi per role (User, Moderator, Super Admin).
- Header menempel di atas dengan latar `canvas/80` dan blur. Isinya logo kompas Kelana (berputar saat hover), menu tengah (Beranda, Planner, Riwayat, Feed), badge sisa kuota (`4/5 generate`), dan avatar.
- Di bawah breakpoint `md`, menu pindah ke tab bar mengambang di bawah layar (ikon dan label). Konten diberi ruang bawah `pb-28`.
- Moderator dan Super Admin mendapat menu tambahan (misalnya Moderasi dan Admin) dengan pola tombol yang sama. Prototipe baru menampilkan menu User.
- Pergantian halaman memakai `fade-up` dan menggulir ke atas.
- Lebar konten `max-w-7xl`, jarak atas dan bawah halaman `py-8 lg:py-12`.

### 8.7 Spesifikasi halaman

| Halaman | Rute (bagian 6) | Prototipe |
|---|---|---|
| Beranda | `/` | `src/views/Landing.tsx` |
| Planner | `/planner` | `src/views/Planner.tsx` |
| Hasil | `/trips/(:num)` | `src/views/Results.tsx` |
| Riwayat dan Sampah | `/trips`, `/trips/trash` | `src/views/History.tsx` |
| Feed | `/feed` | `src/views/Feed.tsx` |

**Beranda**

1. Hero dua kolom. Kiri: badge kuota gratis, judul "Liburan ke (nama destinasi yang berganti) tanpa ribet.", deskripsi, tombol **Mulai Planning** dan **Lihat contoh hasil**, serta bukti sosial. Kanan: komposisi kartu melayang (itinerary Hari 1, Spending, Worst Case, Packing, polaroid Raja Ampat, dan cincin orbit dengan pesawat) yang bergeser mengikuti kursor.
2. Deretan destinasi berjalan dengan foto bulat kecil.
3. Galeri "Destinasi populer" berbentuk grid bento: Raja Ampat 2x2, Danau Toba 2x1, sisanya 1x1. Klik kartu membuka Planner dengan destinasi terisi.
4. Empat hasil (Itinerary, Worst Case, Smart Packing, Spending), cara kerja 4 langkah, ajakan komunitas berlatar oranye, CTA akhir, dan catatan estimasi.

**Planner**

- Dua kolom: kartu wizard (2/3) dan ringkasan perjalanan yang menempel (1/3). Ringkasan ikut berubah saat diisi dan menampilkan foto destinasi.
- Wizard 4 langkah (satu halaman, tampil bergantian lewat Alpine.js) dan halaman review. Stepper berisi 5 penanda; langkah yang sudah selesai bisa diklik untuk kembali.
- Validasi (FR-PLN-02) diperiksa saat menekan **Lanjut**:

| Langkah | Isian | Aturan |
|---|---|---|
| 1. Destinasi | Teks dan 8 tile berfoto | 2 sampai 100 karakter |
| 2. Tanggal dan waktu | Tanggal pergi dan pulang, jam mulai dan selesai | Tanggal pergi tidak di masa lalu, tanggal pulang tidak sebelum tanggal pergi, durasi maksimal 7 hari, jam selesai setelah jam mulai |
| 3. Budget | Slider Rp500 ribu sampai Rp20 juta (langkah Rp100 ribu), preset 1 jt, 2,5 jt, 5 jt, 10 jt, jumlah orang 1 sampai 10 | Budget minimal Rp300.000. Tampilkan perkiraan per orang per hari: di bawah Rp300 ribu Hemat, di bawah Rp750 ribu Nyaman, selebihnya Leluasa |
| 4. Filter | Chip gaya liburan, transportasi, makanan, aksesibilitas, pergi bersama, serta catatan maksimal 200 karakter | Opsional |
| Review | Ringkasan dengan tombol ubah per bagian, sisa kuota, mode LLM | Jika kuota habis, Planning ditolak |

- Layar loading saat generate: kirim AJAX, tampilkan foto destinasi, pesawat, progres, dan pesan bertahap (membaca destinasi, menyusun jadwal, rencana cadangan, daftar bawaan, menghitung ulang biaya), lalu redirect saat selesai. Batas waktu 60 detik.
- Pada gagal tampilkan pesan dan tombol **Coba lagi**, tanpa memotong kuota. Layar gagal ini belum ada di prototipe.

**Hasil**

- Header berfoto (zoom pelan, overlay oranye) berisi badge status, versi, mode mock, dan nama objek foto, lalu judul destinasi serta tanggal, durasi, jam aktif, jumlah orang, dan budget.
- Aksi: **Edit** (disimpan sebagai versi baru, maksimal 10), **Revisi AI** (panel permintaan, pratinjau, lalu Terima atau Batal; dihitung 1 generate), **Versi** (daftar versi dan Pulihkan), **Export** (PDF atau Excel), dan **Bagikan** (ke feed).
- Disclaimer bahwa harga dan jam buka adalah estimasi (FR-PLN-07).
- Empat tab:
  - **Itinerary:** kolom kiri berisi ringkasan AI, filter, pilihan hari, dan statistik hari itu. Kolom kanan berisi timeline per jam. Warna ikon kategori: makan `brand-500`, wisata `brand-100`, transport `ink`, istirahat putih bergaris.
  - **Worst Case:** kartu buka-tutup dua kolom dengan badge risiko (Tinggi `danger`, Sedang `warning`, Rendah `success`), dampak, dan kotak rencana cadangan.
  - **Smart Packing:** kartu progres gelap, tombol **Tandai semua** atau **Reset daftar**, confetti saat 100%, dan kartu per kategori dengan checkbox.
  - **Spending:** cincin persentase budget (merah jika melebihi), total, budget, sisa atau kelebihan, bar per kategori, dan catatan bahwa biaya dihitung ulang server.

**Riwayat dan Sampah**

- Tab **Trip saya** dan **Sampah** beserta jumlahnya, pencarian destinasi, dan chip status (Semua, Selesai, Diproses, Gagal).
- Kartu trip berfoto berisi badge status, tanggal, durasi, budget, jumlah versi, dan waktu dibuat. Aksi: **Lihat** (atau **Coba lagi** jika gagal), Export, dan Hapus.
- Hapus memakai konfirmasi di dalam kartu ("Pindahkan ke Sampah?"), lalu kartu mengecil dan menghilang.
- Sampah berisi daftar dengan foto hitam putih, tombol **Pulihkan**, dan **Hapus permanen** dengan konfirmasi kedua.
- Pagination (FR-HIS-01) belum ada di prototipe. Tambahkan di bawah grid dengan tombol `secondary`.

**Feed**

- Dua kolom: konten (2/3) dan kolom samping (1/3) berisi saran akun dan destinasi trending.
- Bar story: cincin oranye berputar untuk story yang belum dilihat, abu-abu untuk yang sudah. Story tampil layar penuh 9:16 dengan foto, progres 4,5 detik per story, dan ketuk kiri atau kanan untuk berpindah.
- Kartu post berisi penulis, tombol Ikuti, dan tombol laporkan; snapshot itinerary berfoto (durasi, budget atau "Budget disembunyikan", 3 sorotan bernomor); like dengan ledakan hati (juga lewat ketuk dua kali); komentar yang bisa dibuka; **Salin itinerary** (tanpa memotong kuota); dan kirim lewat DM.

**Belum didesain:** login dan register, profile, panel Moderator, panel Super Admin, DM, dan notifikasi. Gunakan pola yang sama: Card sebagai wadah, Field untuk form, Tabs untuk sub-halaman, Badge untuk status, dan konfirmasi di dalam kartu untuk aksi berbahaya.

### 8.8 Status dan umpan balik

| Situasi | Tampilan |
|---|---|
| Trip `done` | Badge `success` "Selesai" |
| Trip `pending` | Badge `warning` "Diproses" dengan ikon berputar, foto berkilau (`shimmer`), tombol Lihat nonaktif |
| Trip `failed` | Badge `danger` "Gagal", foto hitam putih, tombol **Coba lagi** |
| Aksi berhasil | Toast, misalnya "Itinerary Bandung disalin ke Riwayat, tanpa memotong kuota" |
| Isian tidak valid | Pesan merah di bawah isian dan animasi `shake` |
| Daftar kosong | Ikon melayang, judul, dan saran langkah berikutnya |
| Aksi berbahaya | Konfirmasi di dalam kartu, bukan modal. Hapus permanen butuh konfirmasi kedua |
| Melebihi budget | Cincin dan baris sisa berwarna `danger` |

### 8.9 Aksesibilitas

- Semua elemen interaktif punya fokus terlihat (`shadow-glow`). Jangan menghapus outline tanpa pengganti.
- Teks putih di atas foto hanya boleh berada di atas overlay gelap. Teks isi memakai `ink` atau `ink-soft` di atas putih.
- Atribut ARIA mengikuti prototipe: `role="tablist"` dan `role="tab"` dengan `aria-selected`, `aria-pressed` pada chip dan tile, `role="checkbox"` dengan `aria-checked`, `aria-expanded` pada buka-tutup, `aria-current` pada menu dan stepper, `aria-live` pada toast, serta `role="dialog"` dengan `aria-modal` pada story.
- Target sentuh minimal `h-9`; tab bar ponsel `h-14`.
- Ketuk dua kali hanya jalan pintas; tombol Like tetap tersedia.
- Semua keluaran memakai `esc()` untuk mencegah XSS.

### 8.10 Pemetaan ke CI4, Tailwind, dan Alpine.js

**Layout** `app/Views/layouts/main.php`:

```php
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= esc($title ?? 'Kelana') ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Plus+Jakarta+Sans:wght@400..800&display=swap" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <style type="text/tailwindcss">
    /* Salin blok @theme, @utility, @layer base, dan media reduced-motion dari src/index.css. */
  </style>
  <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.x.x/dist/cdn.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body>
  <?= $this->include('partials/nav') ?>
  <main><?= $this->renderSection('content') ?></main>
</body>
</html>
```

Halaman memakai `$this->extend('layouts/main')` dan `$this->section('content')`.

**Komponen:** buat partial di `app/Views/components/` (misalnya `button.php`, `badge.php`, `card.php`) yang menyalin kelas Tailwind tiap varian dari `src/components/ui.tsx`. Panggil dengan `view('components/badge', ['tone' => 'success', 'label' => 'Selesai'])`.

**Ikon:** Lucide versi CDN (`https://unpkg.com/lucide@latest`), tulis `<i data-lucide="map-pin"></i>`, lalu panggil `lucide.createIcons()`.

**State React ke Alpine.js:**

| Prototipe (React) | CI4 dan Alpine.js |
|---|---|
| `useState` di komponen | `x-data="{ ... }"` |
| Render bersyarat | `x-show` dengan `x-transition`, atau `x-if` |
| Daftar dari data | `foreach` PHP. `x-for` hanya untuk data yang berubah di browser |
| Tabs dengan indikator bergeser | `x-data="{ tab: 'itinerary' }"`, indikator memakai `:style="'transform: translateX(' + index * 100 + '%)'"` |
| Wizard | `x-data="{ step: 0 }"` dengan validasi di browser dan validasi ulang di server |
| Reveal saat di-scroll | Plugin Intersect: `x-intersect.once="shown = true"` |
| Toast | `Alpine.store('toast', ...)` yang didaftarkan di event `alpine:init` pada layout |
| Like, komentar, follow | `fetch` POST dengan header `X-CSRF-TOKEN` berisi `csrf_hash()`, lalu perbarui state |
| Data contoh `src/data.ts` | Data dari controller. Spending tetap dihitung server (bagian 7.3) |

**Aset:** salin `src/assets/destinations/*.webp` ke `public/img/destinations/` dan simpan pemetaan destinasi ke foto di satu tempat, misalnya `app/Config/Destinations.php`.

Tailwind versi browser cukup untuk pengembangan dan demo di localhost. Jika butuh CSS statis, gunakan Tailwind CLI untuk membangun `public/css/app.css`.

### 8.11 Aturan implementasi

- Pakai token (`bg-brand-500`, `text-ink-soft`, `rounded-card`), bukan nilai hex langsung di view.
- Satu tombol `primary` per area. Aksi lain memakai `secondary`, `soft`, atau `ghost`.
- Setiap aksi pengguna diberi umpan balik: perubahan state, animasi, atau toast.
- Semua teks antarmuka berbahasa Indonesia. Angka dan tanggal memakai format `id-ID` dan zona waktu `Asia/Jakarta`.
- Tampilkan disclaimer estimasi di setiap hasil.
- Jangan menaruh API key atau logika LLM di frontend (bagian 10).

## 9. Export

- `ExportService::toPdf($versionId)` memakai Dompdf dari view HTML khusus cetak.
- `ExportService::toExcel($versionId)` memakai PhpSpreadsheet dengan satu sheet per bagian (Itinerary, Worst Case, Smart Packing, Spending).
- Export hanya untuk pemilik trip dan memakai versi yang sedang dibuka.

## 10. Keamanan

1. Aktifkan filter `csrf` global di `Config\Filters`, dan set `Config\Security::$csrfProtection = 'session'` karena dokumentasi Shield menganjurkannya saat memakai Session Authenticator.
2. Cek kepemilikan pada setiap query data pribadi (trip, versi, post, DM): filter berdasarkan `user_id` di model atau service, bukan hanya di controller.
3. Output selalu di-escape. Teks bebas dibersihkan sebelum masuk prompt.
4. Upload: whitelist ekstensi (jpg, png, webp), maksimal 2 MB, validasi MIME, nama file diacak, simpan di `writable/uploads`, sajikan lewat controller atau salinan ke `public` yang terkontrol.
5. Rate limit login (fitur Shield) dan aksi sosial (Throttler CI4).
6. `.env` tidak boleh masuk Git. `.gitignore` sudah mengecualikannya.
7. Environment `production` untuk demo publik; `development` hanya lokal.
8. Moderator tidak membaca DM kecuali snapshot laporan.

## 11. Konfigurasi `.env` (contoh, tanpa rahasia)

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080/'
app.appTimezone = 'Asia/Jakarta'

database.default.hostname = localhost
database.default.database = kelana
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306

llm.driver = mock
llm.geminiApiKey =
llm.geminiModel =
llm.dailyQuota = 5
llm.timeout = 60
llm.maxDays = 7
llm.maxVersions = 10
```

Setiap kunci `llm.*` memetakan ke properti publik di `app/Config/Llm.php`. Nilai `llm.geminiApiKey` jangan pernah ditulis ke repositori.

## 12. Deployment dan operasi

- **Pengembangan:** `php spark serve` (port 8080 sesuai `baseURL` default) atau Laragon/XAMPP dengan document root ke folder `public`.
- **Demo:** localhost; tunnel gratis (Cloudflare Tunnel atau ngrok) bersifat opsional bila perlu diakses online.
- **Hosting PHP gratis:** boleh dicoba, tetapi uji dahulu karena umumnya tanpa cron, dengan batas koneksi keluar yang dapat mengganggu panggilan LLM.
- **Vercel:** tidak direkomendasikan untuk proyek ini (runtime PHP komunitas, filesystem read-only, database harus eksternal).
- **Pembersihan story:** jalankan `php spark stories:clean` secara manual atau terjadwal bila ada penjadwal.

## 13. Strategi pengujian

| Jenis | Cakupan | Lokasi |
|---|---|---|
| Unit | `ItineraryValidator`, perhitungan spending, `QuotaService`, `SnapshotService` | `tests/unit` |
| Database | Model dan aturan hapus, soft delete trip, unik pasangan | `tests/database` |
| Feature | Alur register, login, planner (mock), edit versi, history, kepemilikan data, laporan dan sanksi | `tests/feature` |
| Manual | Skenario sequence diagram 1 sampai 9, uji IDOR, demo end-to-end | Checklist di `plan.md` |

Perintah: `composer test` (menjalankan PHPUnit sesuai `composer.json`).

## 14. Rujukan diagram

| Diagram | File |
|---|---|
| Alur dan role | `alur-itinerary-website.md` |
| Class diagram | `class-diagram-itinerary.drawio` |
| ERD (notasi Chen) | `erd-itinerary.drawio` |
| LRS | `lrs-itinerary.drawio` |
| Component diagram | `component-diagram-itinerary.drawio` |
| Deployment diagram | `deployment-diagram-itinerary.drawio` |
| Sequence diagram (9 skenario) | `sequence-diagram-itinerary.drawio` |
