# KELANA - Diagram UML & Arsitektur Sistem (UAS)

Dokumen ini memuat seluruh diagram perancangan perangkat lunak untuk sistem **KELANA (Smart Vacation Itinerary Planner)** yang telah diselaraskan 100% dengan implementasi akhir (CodeIgniter 4, CodeIgniter Shield, Google Gemini API, MockProvider, Dompdf, PhpSpreadsheet, Tailwind CSS, Alpine.js, HTMX).

---

## 1. Use Case Diagram

```mermaid
flowchart LR
    subgraph Aktor Eksternal
        Guest["Pengunjung (Guest)"]
        User["Pengguna (Traveler)"]
        Mod["Moderator Komunitas"]
        Admin["Super Admin"]
        LLM["Google Gemini API / Mock"]
        Exporter["Pustaka Export (PDF / Excel)"]
    end

    subgraph Modul Autentikasi & Akun
        UC01["Registrasi Akun"]
        UC02["Masuk (Login) & Keluar"]
        UC03["Kelola Profil & Privasi"]
        UC04["Blokir & Hapus Akun"]
    end

    subgraph Modul Planner & Itinerary
        UC05["Isi Wizard 4 Langkah"]
        UC06["Generate Itinerary Cerdas"]
        UC07["Edit Manual (Maks. 10 Versi)"]
        UC08["Revisi via AI (Pratinjau & Terapkan)"]
        UC09["Ekspor Itinerary (PDF / Excel)"]
        UC10["Riwayat & Tempat Sampah (Soft Delete)"]
    end

    subgraph Modul Sosial & Interaksi
        UC11["Unggah & Tonton Story 24 Jam"]
        UC12["Bagikan Trip ke Feed (Snapshot)"]
        UC13["Salin Rencana (0 Kuota / Tanpa AI)"]
        UC14["Suka & Komentar"]
        UC15["Follow & Konfirmasi Akun Privat"]
        UC16["Direct Message (Mutual Follow & Polling)"]
    end

    subgraph Modul Moderasi & Pengawasan
        UC17["Laporkan Konten (Bukti Snapshot)"]
        UC18["Moderasi Laporan (Peringatan & Suspend 1-30 Hari)"]
        UC19["Eskalasi Kasus Berat"]
        UC20["Ajukan Banding Sanksi"]
        UC21["Kelola Pengguna, Peran & Ban Permanen"]
        UC22["Putuskan Banding"]
        UC23["Ubah Mode LLM & Slider Kuota"]
        UC24["Inspeksi Audit Log & LLM Logs (Read-Only)"]
    end

    %% Hubungan Aktor Guest
    Guest --> UC01
    Guest --> UC02

    %% Hubungan Aktor User
    User --> UC02
    User --> UC03
    User --> UC04
    User --> UC05
    User --> UC06
    User --> UC07
    User --> UC08
    User --> UC09
    User --> UC10
    User --> UC11
    User --> UC12
    User --> UC13
    User --> UC14
    User --> UC15
    User --> UC16
    User --> UC17
    User --> UC20

    %% Hubungan Sistem Pendukung
    UC06 -.-> LLM
    UC08 -.-> LLM
    UC09 -.-> Exporter

    %% Hubungan Moderator
    Mod --> UC18
    Mod --> UC19

    %% Hubungan Super Admin
    Admin --> UC21
    Admin --> UC22
    Admin --> UC23
    Admin --> UC24
```

---

## 2. Entity Relationship Diagram (ERD Relasional)

```mermaid
erDiagram
    USERS ||--|| PROFILES : "memiliki"
    USERS ||--o{ TRIPS : "membuat"
    USERS ||--o{ POSTS : "membuat"
    USERS ||--o{ COMMENTS : "menulis"
    USERS ||--o{ LIKES : "memberi"
    USERS ||--o{ FOLLOWS : "mengikuti"
    USERS ||--o{ BLOCKS : "memblokir"
    USERS ||--o{ NOTIFICATIONS : "menerima"
    USERS ||--o{ STORIES : "mengunggah"
    USERS ||--o{ MESSAGES : "mengirim/menerima"
    USERS ||--o{ REPORTS : "melaporkan/dilaporkan"
    USERS ||--o{ SANCTIONS : "menerima"
    USERS ||--o{ APPEALS : "mengajukan"
    USERS ||--o{ AUDIT_LOGS : "dilakukan_oleh"

    TRIPS ||--|{ TRIP_VERSIONS : "memiliki versi 1..10"
    TRIP_VERSIONS ||--o{ ITINERARY_ITEMS : "memuat agenda"
    TRIP_VERSIONS ||--o{ WORST_CASES : "memuat risiko"
    TRIP_VERSIONS ||--o{ PACKING_ITEMS : "memuat barang"
    TRIP_VERSIONS ||--o{ SPENDING_ITEMS : "memuat pos biaya"

    REPORTS ||--o| SANCTIONS : "menghasilkan"
    SANCTIONS ||--o| APPEALS : "memiliki banding 1x"

    USERS {
        int id PK
        string username
        string status
        datetime created_at
        datetime updated_at
    }

    PROFILES {
        int id PK
        int user_id FK
        string display_name
        string bio
        string avatar
        boolean is_private
        boolean must_change_password
    }

    TRIPS {
        int id PK
        int user_id FK
        string destination
        date start_date
        date end_date
        bigint budget
        string currency
        int people_count
        text filters
        string status
        datetime deleted_at
    }

    TRIP_VERSIONS {
        int id PK
        int trip_id FK
        int version_no
        text summary
        string source
        string model
        datetime created_at
    }

    ITINERARY_ITEMS {
        int id PK
        int version_id FK
        int day_number
        time activity_time
        string activity_title
        string location_name
        string category
        int estimated_cost
        text notes
    }

    SPENDING_ITEMS {
        int id PK
        int version_id FK
        string category
        int total_amount
    }

    POSTS {
        int id PK
        int user_id FK
        text caption
        string photo
        text trip_snapshot
        boolean hide_budget
        boolean hide_dates
        datetime created_at
    }

    STORIES {
        int id PK
        int user_id FK
        string photo
        string caption
        datetime created_at
    }

    MESSAGES {
        int id PK
        int sender_id FK
        int receiver_id FK
        text body
        boolean is_read
        datetime created_at
    }

    REPORTS {
        int id PK
        int reporter_id FK
        int reported_user_id FK
        string content_type
        int content_id
        string reason
        text content_snapshot
        string status
    }

    SANCTIONS {
        int id PK
        int user_id FK
        int report_id FK
        string type
        int days
        string reason
        datetime end_at
    }

    APPEALS {
        int id PK
        int user_id FK
        int sanction_id FK
        text reason
        string status
        text decision_note
    }

    AUDIT_LOGS {
        int id PK
        int actor_id FK
        string action
        string target_type
        int target_id
        text note
        datetime created_at
    }
```

---

## 3. Activity Diagram: Alur Pembuatan Itinerary & Fallback AI

```mermaid
flowchart TD
    Start([Mulai: Klik Buat Itinerary]) --> Step1[Langkah 1: Destinasi & Tanggal]
    Step1 --> Step2[Langkah 2: Budget, Mata Uang, Jumlah Orang]
    Step2 --> Step3[Langkah 3: Gaya Perjalanan & Preferensi]
    Step3 --> Step4[Langkah 4: Review Data & Klik Generate]
    Step4 --> ValidasiInput{Input Valid?}
    
    ValidasiInput -- Tidak --> TampilGalat[Tampilkan Pesan Validasi Form]
    TampilGalat --> Step1

    ValidasiInput -- Ya --> CekKuota{Cek Kuota Harian Pengguna}
    CekKuota -- Kuota Habis (0 Sisa) --> TolakKuota[Tampilkan Notifikasi Kuota Habis & Jam Reset 00:00 WIB]
    TolakKuota --> SelesaiGagal([Batal / Menunggu Esok])

    CekKuota -- Kuota Ada --> AcquireLock[Klaim FileLock Atomik Mencegah Re-entrance]
    AcquireLock --> CekMode{Pengaturan Mode Sistem Super Admin}

    CekMode -- Mode Mock Aktif --> PanggilMock[Panggil MockProvider Deterministik]
    
    CekMode -- Mode Gemini Aktif --> PanggilGemini[Kirim Payload REST ke Google Gemini API]
    PanggilGemini --> ResponseGemini{Koneksi Sukses & 200 OK?}

    ResponseGemini -- Gagal / 429 / Timeout --> FallbackMock[Fallback Otomatis ke MockProvider dengan Banner Peringatan]
    
    ResponseGemini -- Sukses --> ValidasiJSON{Lolos ResponseValidator?}
    ValidasiJSON -- Gagal --> RetryGemini[Coba Ulang 1x dengan Hint Error Skema]
    RetryGemini --> RetryValid{Validasi Berhasil?}
    RetryValid -- Gagal --> FallbackMock
    RetryValid -- Sukses --> PotongKuota[Hitung Pemotongan Kuota & Catat Sukses di llm_logs]

    PanggilMock --> SimpanVersi[Simpan ke trip_versions: Versi 1]
    FallbackMock --> SimpanVersi
    PotongKuota --> SimpanVersi

    SimpanVersi --> RecalcPHP[Kalkulasi Ulang Spending Total & Kategori Murni PHP]
    RecalcPHP --> SimpanDetail[Simpan ItineraryItems, WorstCases, Packing, Spending]
    SimpanDetail --> ReleaseLock[Lepas FileLock]
    ReleaseLock --> UpdateStatusDone[Update Status Trip = done]
    UpdateStatusDone --> RedirectHasil[Arahkan ke Halaman Hasil 4 Tab]
    RedirectHasil --> Selesai([Selesai])
```

---

## 4. Sequence Diagram: Generate Itinerary (Wizard hingga Hasil 4 Tab)

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna (Browser)
    participant TC as TripController
    participant LS as LlmService
    participant FL as FileLock
    participant GP as GeminiProvider
    participant MP as MockProvider
    participant RV as ResponseValidator
    participant SC as SpendingCalculator
    participant DB as Basis Data (MySQL)

    User->>TC: POST /trips (Data Wizard)
    TC->>DB: INSERT trips (status: pending)
    TC-->>User: Redirect /trips/{id}/loading

    User->>TC: POST /trips/{id}/generate
    TC->>LS: generate(tripData, userId, tripId)
    LS->>FL: acquire("generate_user_{id}")
    FL-->>LS: Lock granted (true)

    LS->>DB: Cek daily_quota & llm_logs hari ini
    DB-->>LS: Kuota tersedia (sisa > 0)
    LS->>DB: Cek settings (llm_mode)
    DB-->>LS: Mode = gemini

    LS->>GP: generate(prompt)
    alt Gemini Sukses
        GP-->>LS: JSON Respon (200 OK)
        LS->>RV: validate(parsedJson, days)
        RV-->>LS: Valid (true)
        LS->>DB: INSERT llm_logs (gemini, status: success)
    else Gemini Gangguan / Kuota 429 / Kunci Kosong
        GP-->>LS: ProviderUnavailableException
        LS->>DB: INSERT llm_logs (gemini, status: failed)
        LS->>MP: generate(prompt)
        MP-->>LS: Mock Itinerary Data (Indonesian)
        LS->>DB: INSERT llm_logs (mock, status: success)
    end

    LS->>SC: calculate(itineraryItems)
    SC-->>LS: spending breakdown & total (PHP murni)

    LS->>FL: release("generate_user_{id}")
    LS-->>TC: Array Hasil (data, spending, provider, is_fallback)

    TC->>DB: Transaksi simpan trip_versions (v1) + items
    TC->>DB: UPDATE trips (status: done)
    TC-->>User: 200 OK (Polling status selesai)

    User->>TC: GET /trips/{id}
    TC-->>User: Render View Hasil (4 Tab, Pemilih Versi, Banner AI/Mock)
```

---

## 5. Sequence Diagram: Revisi AI & Salin Rencana Sosial (Tanpa Kuota)

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna
    participant TC as TripController
    participant PC as PostController
    participant LS as LlmService
    participant DB as Basis Data (MySQL)

    %% Skenario A: Revisi LLM Berpratinjau
    Note over User, DB: Alur Revisi LLM dengan Konfirmasi
    User->>TC: POST /trips/{id}/revision/preview ("Kurangi wisata pantai hari ke-2")
    TC->>LS: generateRevision(currentVersion, instruksi)
    LS-->>TC: Data Hasil Revisi (di-cache/session sementara)
    TC-->>User: Tampilkan Modal Pratinjau Revisi (Sebelum & Sesudah)

    alt Pengguna Menerima
        User->>TC: POST /trips/{id}/revision/apply
        TC->>DB: INSERT trip_versions (version_no = N+1, source = revision)
        TC->>DB: Simpan ulang detail agenda & spending baru
        TC-->>User: Flash: "Versi baru berhasil diterapkan"
    else Pengguna Membatalkan
        User->>TC: Klik Batal
        TC-->>User: Tutup modal (data pratinjau dibuang, versi aktif tetap)
    end

    %% Skenario B: Salin Rencana dari Feed (Instant Copy)
    Note over User, DB: Alur Salin Rencana Komunitas (0 Kuota & Tanpa AI)
    User->>PC: POST /posts/{postId}/copy
    PC->>DB: SELECT trip_snapshot FROM posts WHERE id = postId
    DB-->>PC: Snapshot JSON terisolasi
    PC->>DB: INSERT INTO trips (user_id = myId, status = done)
    PC->>DB: INSERT INTO trip_versions (version_no = 1, source = copied)
    PC->>DB: Duplikasi seluruh agenda dari snapshot
    Note over PC, DB: Tidak memanggil LlmService & tidak memotong kuota harian!
    PC-->>User: Redirect ke /trips/{newId} ("Trip berhasil disalin!")
```

---

## 6. Sequence Diagram: Moderasi Laporan, Sanksi Berjenjang, & Banding

```mermaid
sequenceDiagram
    autonumber
    actor Pelapor as Pengguna Pelapor
    actor Terlapor as Pengguna Terlapor
    actor Mod as Moderator
    actor Admin as Super Admin
    participant RC as ReportController
    participant MC as ModeratorController
    participant AC as AdminController
    participant ApC as AppealController
    participant DB as Basis Data (MySQL)

    Pelapor->>RC: POST /reports (content_type, content_id, alasan)
    RC->>DB: Simpan report + content_snapshot otomatis (status: open)
    RC-->>Pelapor: Flash: "Laporan diterima"

    Mod->>MC: GET /moderator (Daftar Laporan)
    Mod->>MC: POST /moderator/reports/{id}/action (decision: suspend, days: 7, note: "Spam")
    MC->>DB: INSERT sanctions (user_id = terlapor, type = suspend, days = 7)
    MC->>DB: UPDATE reports (status: handled)
    MC->>DB: INSERT audit_logs (actor: mod, action: SANCTION_LEVEL_2_SUSPEND)
    MC-->>Mod: "Sanksi berhasil diterapkan"

    Terlapor->>ApC: Akses aplikasi saat masa suspend
    Note over Terlapor, ApC: Dicegat oleh SanctionFilter -> Redirect ke /sanctioned
    ApC-->>Terlapor: Halaman Sanctioned (Menampilkan alasan sanksi & sisa hari)

    Terlapor->>ApC: POST /appeals (alasan banding)
    ApC->>DB: INSERT appeals (status: pending, sanksi_id = sanksi)
    ApC-->>Terlapor: "Banding terkirim untuk ditinjau Super Admin"

    Admin->>AC: GET /admin/appeals
    Admin->>AC: POST /admin/appeals/{id}/decide (decision: approve, note: "Diterima")
    AC->>DB: UPDATE appeals (status: approved)
    AC->>DB: DELETE FROM sanctions WHERE id = sanction_id (Akun pulih)
    AC->>DB: INSERT audit_logs (actor: admin, action: APPROVE_APPEAL)
    AC-->>Admin: "Keputusan banding disimpan"
```

---

## 7. Component Diagram

```mermaid
flowchart TD
    subgraph Klien / Presentasi
        Browser["Peramban Web Klien (Localhost)"]
        UI["Aset Front-End Lokal (Tailwind CSS, Alpine.js, HTMX)"]
    end

    subgraph Framework Aplikasi
        CI4["CodeIgniter 4 Core (MVC Kernel)"]
        Shield["CodeIgniter Shield (Auth & Session Engine)"]
        Filters["HTTP Filters (SessionFilter, SanctionFilter)"]
        Routes["Konfigurasi Routing (app/Config/Routes.php)"]
    end

    subgraph Kontroler KELANA
        C_Trip["TripController (Wizard, Hasil, Edit, Revisi, Ekspor)"]
        C_Social["FeedController & PostController"]
        C_Comm["StoryController & MessageController (M2b)"]
        C_Mod["ModeratorController & ReportController"]
        C_Admin["AdminController & AppealController"]
    end

    subgraph Lapisan Pustaka Murni
        L_LLM["LlmService (Orchestrator)"]
        L_Val["ResponseValidator"]
        L_Calc["SpendingCalculator"]
        L_Lock["FileLock"]
        L_Prompt["PromptBuilder"]
        L_Gemini["GeminiProvider (Google AI Studio REST Client)"]
        L_Mock["MockProvider (Deterministik Cadangan Offline)"]
        L_ExpPdf["PdfExporter (Dompdf)"]
        L_ExpXls["ExcelExporter (PhpSpreadsheet)"]
    end

    subgraph Penyimpanan & Eksternal
        MySQL[("Basis Data Relasional MySQL (kelana & kelana_test)")]
        Writable["Penyimpanan Berkas Lokal (writable/uploads/, writable/locks/)"]
        GoogleAI["Google Gemini API Cloud (Cloud Eksternal via HTTPS)"]
    end

    Browser <--> UI
    UI <--> Routes
    Routes --> Filters
    Filters --> Shield
    Shield --> CI4
    CI4 --> C_Trip & C_Social & C_Comm & C_Mod & C_Admin

    C_Trip --> L_LLM
    C_Trip --> L_ExpPdf & L_ExpXls
    L_LLM --> L_Lock
    L_LLM --> L_Prompt
    L_LLM --> L_Val
    L_LLM --> L_Calc
    L_LLM --> L_Gemini
    L_LLM --> L_Mock

    L_Gemini -.->|HTTPS REST| GoogleAI
    L_Lock --> Writable
    C_Social & C_Comm --> Writable
    C_Trip & C_Social & C_Comm & C_Mod & C_Admin --> MySQL
```

---

## 8. Deployment Diagram

```mermaid
flowchart TD
    subgraph Stasiun Kerja Lokal Penguji / Pengembang
        subgraph Lingkungan Peramban
            BrowserNode["Google Chrome / Microsoft Edge / Firefox"]
        end

        subgraph Server Web & Runtime Lokal
            ApacheNode["Apache HTTP Server (XAMPP / Laragon) :80 / :8080"]
            PHPNode["PHP Runtime 8.2.12 (CLI & Module)"]
            
            subgraph Ekstensi PHP Terkonfigurasi
                ExtCurl["ext-curl (Panggilan API Gemini)"]
                ExtGD["ext-gd (Pemrosesan Gambar PhpSpreadsheet)"]
                ExtSqlite["ext-sqlite3 (Dukungan Testing)"]
                ExtMbstring["ext-mbstring & openssl"]
            end
        end

        subgraph Sistem Berkas Lokal
            AppCode["Direktori Proyek (D:\Project\kelana\)"]
            LocalAssets["Aset Web Lokal (public/assets/)"]
            UploadStore["Penyimpanan Unggahan (writable/uploads/)"]
            LockStore["Penyimpanan Kunci Atomik (writable/locks/)"]
        end

        subgraph Server Basis Data
            MySQLNode["MySQL Server 8.0 / MariaDB (:3306)"]
            DBDev[("Database: kelana")]
            DBTest[("Database: kelana_test")]
        end
    end

    subgraph Cloud Google AI Eksternal
        GeminiNode["Google AI Studio Endpoint (generativelanguage.googleapis.com)"]
    end

    BrowserNode -->|HTTP Request / Response| ApacheNode
    ApacheNode --> PHPNode
    PHPNode --> AppCode
    PHPNode --> ExtCurl & ExtGD & ExtSqlite & ExtMbstring
    AppCode --> LocalAssets & UploadStore & LockStore
    PHPNode -->|TCP 3306 PDO/MySQLi| MySQLNode
    MySQLNode --> DBDev & DBTest
    PHPNode -.->|HTTPS Port 443 TLS 1.3| GeminiNode
```
