# AGENTS.md — Pedoman Kerja Agent & Standar Pengembangan Sistem Digitalisasi Pemeriksaan Kondisi Ban (PKB)

Dokumen ini menjadi acuan tunggal (*single source of truth*) bagi seluruh AI coding agent dan pengembang dalam merancang, membangun, menguji, dan memelihara sistem informasi **Digitalisasi Pemeriksaan Kondisi Ban pada Pengujian Kendaraan Bermotor (PKB)**.

---

## 1. Visi Sistem & Paradigma Arsitektur

Sistem ini mendigitalisasi proses inspeksi fisik ban kendaraan bermotor pada unit Pengujian Kendaraan Bermotor (PKB) untuk menggantikan pencatatan manual, menghilangkan inkonsistensi penilaian petugas, dan menyediakan rekam jejak pengujian yang dapat diaudit.

### 1.1 Alur Inti Input–Proses–Output (IPO)
Seluruh modul aplikasi wajib selaras dengan alur kerja domain PKB berikut:

1. **Input (`/vehicles` & `/inspections/create`):**
   - Identifikasi kendaraan dari data master (nomor uji/registrasi, nomor rangka, jenis/kategori kendaraan, merek/tahun).
   - Input hasil pengukuran fisik setiap posisi ban terpasang:
     - **Tekanan angin ban** (dalam `PSI` dan/atau `kPa`).
     - **Kedalaman tapak/alur ban** (*tread depth* dalam `mm`).
     - **Kondisi dinding samping ban** (*sidewall*: `normal`, `retak`, `benjol`, `sobek`, `aus_tidak_merata`).
     - **Catatan visual tambahan** per ban maupun catatan umum kendaraan.
2. **Proses (`TireEvaluationService` & MySQL Transaction):**
   - Validasi integritas dan rentang masuk akal (*sanity check*) pada sisi klien dan server.
   - Pencocokan otomatis parameter setiap ban terhadap **Standar Kelayakan Ban aktif** di database MySQL sesuai kategori kendaraan.
   - Penentuan status kelayakan per ban dan agregasi status akhir kendaraan (`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`).
   - Penyimpanan atomik hasil inspeksi ke MySQL beserta *snapshot* parameter standar yang berlaku saat pengujian dilakukan.
3. **Output (`/dashboard`, `/inspections`, & `/inspections/{id}/report`):**
   - Penetapan status kelayakan ban secara real-time beserta alasan teknis jika ditemukan penyimpangan.
   - Laporan digital resmi terstandar yang siap dicetak (`@media print`) dan diunduh dalam format PDF.
   - Riwayat pengujian terstruktur yang mudah ditelusuri berdasarkan tanggal, kendaraan, status, maupun petugas penguji.

### 1.2 Prinsip Arsitektur: *Service-Oriented Modular Monolith*
- Aplikasi dibangun sebagai **Laravel Fullstack Monolith** dengan pemisahan lapisan tanggung jawab yang tegas agar mudah dirawat, diuji secara otomatis, dan bebas dari *fat controller* maupun logika bisnis di dalam *view*.
- **Aturan Ketergantungan Lapisan:**
  `Blade UI / Tailwind` -> `Controller & FormRequest` -> `Domain Service / Action` -> `Eloquent Model` -> `MySQL`

---

## 2. Spesifikasi Tech Stack & Standar Lingkungan

| Komponen | Teknologi / Standar Wajib | Keterangan Penggunaan |
| :--- | :--- | :--- |
| **Bahasa Pemrograman** | PHP 8.2+ (`declare(strict_types=1);`) | Wajib menggunakan *typed properties*, *return types*, dan PHP Enums. |
| **Backend Framework** | Laravel 11.x (Fullstack) | Routing, Eloquent ORM, Validation, Policies, Blade Engine, Queue/Scheduler. |
| **Database Utama** | MySQL 8.0+ (`InnoDB`, `utf8mb4`) | Penyimpanan relasional dengan transaksi ACID dan *foreign key constraints*. |
| **Frontend & Styling** | Tailwind CSS 3.4+ & Alpine.js 3.x | Antarmuka responsif, interaktivitas form dinamis per posisi roda, dan `@media print`. |
| **Asset Bundler** | Vite | Kompilasi CSS/JS teroptimasi untuk produksi. |
| **Generator PDF** | `barryvdh/laravel-dompdf` | Rendering laporan resmi PKB ke PDF menggunakan template Blade khusus cetak. |
| **Testing Framework** | PHPUnit / Pest PHP + Laravel Dusk | Pengujian unit mesin validasi ban, pengujian fitur HTTP/RBAC, dan E2E browser. |

---

## 3. Struktur Direktori & Modul Laravel Fullstack

Agent wajib mengikuti tata letak direktori berikut saat membuat file baru:

```text
pkb-tire-inspection/
├── app/
│   ├── Enums/                             # Enum domain PKB (Role, EligibilityStatus, SidewallCondition, TirePosition, VehicleCategory)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                      # LoginController, LogoutController
│   │   │   ├── DashboardController.php    # Statistik & ringkasan real-time (/dashboard)
│   │   │   ├── VehicleController.php      # CRUD Master Kendaraan (/vehicles)
│   │   │   ├── TireStandardController.php # Pengaturan Standar Kelayakan (/tire-standards)
│   │   │   ├── InspectionController.php   # Create, Store, Index, Show Riwayat (/inspections)
│   │   │   ├── ReportController.php       # Tampilan cetak & unduh PDF (/inspections/{id}/report)
│   │   │   └── UserController.php         # Manajemen Pengguna & Role (/users)
│   │   ├── Middleware/
│   │   │   ├── EnsureUserIsActive.php     # Blokir login/sesi akun nonaktif
│   │   │   └── RoleMiddleware.php         # Pembatasan akses role (admin vs petugas)
│   │   └── Requests/
│   │       ├── StoreVehicleRequest.php
│   │       ├── UpdateVehicleRequest.php
│   │       ├── UpdateTireStandardRequest.php
│   │       ├── StoreInspectionRequest.php
│   │       ├── StoreUserRequest.php
│   │       └── UpdateUserRequest.php
│   ├── Models/                            # User, Vehicle, TireStandard, SidewallRule, Inspection, InspectionTireItem, AuditLog
│   ├── Policies/                          # VehiclePolicy, TireStandardPolicy, InspectionPolicy, UserPolicy
│   ├── Services/
│   │   ├── TireEvaluationService.php      # Mesin inti kalkulasi & evaluasi kelayakan ban
│   │   ├── InspectionService.php          # Orkestrasi transaksi simpan inspeksi + snapshot standar
│   │   ├── DashboardMetricService.php     # Agregasi metrik dashboard PKB
│   │   └── ReportPdfService.php           # Penyusunan data & rendering PDF laporan PKB
│   └── Support/
│       └── UnitConverter.php              # Utilitas konversi presisi PSI <-> kPa
├── database/
│   ├── factories/                         # Factory model untuk testing & seeding
│   ├── migrations/                        # Skema tabel MySQL berurutan & deterministik
│   └── seeders/                           # Default Admin, Petugas, Standar Kelayakan PKB, dan data contoh
├── resources/
│   ├── css/
│   │   ├── app.css                        # Entry point Tailwind CSS
│   │   └── print.css                      # Aturan khusus @media print (ukuran A4, margin, page-break)
│   ├── js/
│   │   └── app.js                         # Inisialisasi Alpine.js & kalkulator pratinjau form inspeksi
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php              # Layout utama terautentikasi (sidebar, topbar, alert)
│       │   ├── guest.blade.php            # Layout halaman login
│       │   └── print.blade.php            # Layout bersih khusus cetak & PDF resmi PKB
│       ├── components/                    # Komponen UI reusable (badge status, kartu KPI, tabel, modal)
│       ├── auth/login.blade.php
│       ├── dashboard/index.blade.php
│       ├── vehicles/                      # index, create, edit
│       ├── tire-standards/                # index, edit
│       ├── inspections/                   # create, index, show
│       ├── reports/                       # show (preview + print), pdf (template DomPDF)
│       └── users/                         # index, create, edit
├── routes/
│   └── web.php                            # Definisi seluruh rute terproteksi middleware auth & role
└── tests/
    ├── Unit/                              # Pengujian murni TireEvaluationService & UnitConverter
    └── Feature/                           # Pengujian alur HTTP, validasi, RBAC, dan laporan
```

---

## 4. Konvensi & Standar Skema Database MySQL

Seluruh rancangan database MySQL wajib mematuhi standar rekayasa berikut:

### 4.1 Aturan Penamaan & Tipe Data
- **Engine & Collation:** Gunakan `ENGINE=InnoDB` dan `COLLATE=utf8mb4_unicode_ci` pada seluruh tabel.
- **Nama Tabel & Kolom:** Gunakan `snake_case` bentuk jamak untuk nama tabel (`vehicles`, `tire_standards`, `inspections`, `inspection_tire_items`) dan `snake_case` bentuk tunggal untuk nama kolom.
- **Primary & Foreign Keys:** Gunakan `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`) untuk kunci utama dan `foreignId(...)->constrained()->restrictOnDelete()` untuk relasi historis agar data master yang sudah memiliki riwayat uji tidak terhapus secara tidak sengaja.
- **Presisi Numerik Pengukuran:** Dilarang menggunakan `FLOAT` atau `DOUBLE` untuk data teknis pengujian. Wajib menggunakan `DECIMAL`:
  - Tekanan angin (`PSI` / `kPa`): `DECIMAL(6,2)` (contoh: `35.50` PSI atau `244.76` kPa).
  - Kedalaman tapak (`mm`): `DECIMAL(4,2)` (contoh: `4.25` mm, batas minimum `1.00` mm).
- **Timestamp & Soft Deletes:** Seluruh tabel master (`users`, `vehicles`, `tire_standards`) wajib memiliki `created_at`, `updated_at`, dan `deleted_at` (*soft deletes*). Tabel transaksi (`inspections`) memiliki `inspected_at`, `created_at`, `updated_at` tanpa penghapusan permanen oleh pengguna biasa.

### 4.2 Pola *Historical Snapshot* (Integritas Audit PKB)
- Parameter standar kelayakan di tabel `tire_standards` dapat diubah sewaktu-waktu oleh **Admin / Supervisor PKB** sesuai pembaruan regulasi.
- Saat transaksi pengujian disimpan ke tabel `inspections` dan `inspection_tire_items`, sistem **wajib menyalin nilai ambang batas yang berlaku saat itu** (misalnya `applied_min_tread_depth_mm`, `applied_min_pressure_psi`, `applied_max_pressure_psi`) ke dalam rekaman inspeksi.
- Dengan pola ini, laporan historis (`/inspections/{id}/report`) yang dicetak ulang berbulan-bulan kemudian akan tetap menampilkan status kelayakan dan dasar standar yang sah pada tanggal pengujian dilakukan.

### 4.3 Daftar Entitas Utama MySQL
1. `users`: Akun pengguna (`id`, `name`, `username`, `email`, `nip_nrp`, `password`, `role` [`admin`, `petugas`], `is_active`, `remember_token`).
2. `vehicles`: Data induk kendaraan (`id`, `test_number` [nomor uji KIR], `plate_number` [nomor polisi], `chassis_number` [nomor rangka], `vehicle_category` [`mobil_penumpang`, `bus`, `mobil_barang`, `kereta_gandengan`], `brand`, `model`, `manufacture_year`, `axle_count`, `tire_count`).
3. `tire_standards`: Parameter ambang batas kelayakan per kategori kendaraan (`id`, `vehicle_category`, `min_tread_depth_mm`, `warning_tread_depth_mm`, `min_pressure_psi`, `max_pressure_psi`, `pressure_tolerance_percent`, `is_active`, `updated_by`).
4. `sidewall_rules`: Aturan dampak kondisi dinding samping ban (`id`, `condition_code` [`normal`, `retak`, `benjol`, `sobek`, `aus_tidak_merata`], `label`, `resulting_status` [`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`], `description`).
5. `inspections`: Header sesi pengujian kendaraan (`id`, `inspection_code` [kode unik uji, misal `PKB-20261126-0001`], `vehicle_id`, `inspector_id`, `inspected_at`, `overall_status` [`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`], `summary_notes`, `standard_snapshot_json`).
6. `inspection_tire_items`: Detail pengukuran tiap roda (`id`, `inspection_id`, `tire_position` [`FL`, `FR`, `RL`, `RR`, `RL_IN`, `RL_OUT`, `RR_IN`, `RR_OUT`, `SPARE`], `pressure_psi`, `pressure_kpa`, `tread_depth_mm`, `sidewall_condition`, `item_status`, `evaluation_notes`).
7. `audit_logs`: Catatan perubahan konfigurasi standar kelayakan dan manajemen akun untuk akuntabilitas pengawasan.

---

## 5. Alur Kerja Pengembangan & Git Workflow

### 5.1 Siklus Implementasi Fitur (*Vertical Slice*)
Setiap fitur baru dikerjakan secara vertikal dan tuntas sebelum berpindah ke fitur berikutnya:
1. **Skema & Seed:** Buat migrasi MySQL, jalankan `php artisan migrate`, dan perbarui *seeder*/*factory*.
2. **Domain & Service:** Implementasikan aturan bisnis dan kalkulasi di kelas `App\Services\*` menggunakan PHP Enum.
3. **Otorisasi & Validasi:** Buat `FormRequest` dan `Policy` untuk memastikan validasi input serta pemisahan hak akses `admin` vs `petugas`.
4. **Controller & Route:** Hubungkan rute di `routes/web.php` ke controller yang ringkas (maksimal 15–25 baris per method).
5. **Antarmuka Blade & Tailwind:** Bangun tampilan responsif yang konsisten serta dukungan cetak bila relevan.
6. **Verifikasi Otomatis:** Tulis dan jalankan *Unit Test* serta *Feature Test* sebelum menyatakan fitur selesai.

### 5.2 Konvensi Git & Branching
- **Branch Utama:** `main` (stabil, siap rilis) dan `develop` (integrasi fitur).
- **Branch Fitur:** `feat/<nama-modul>` (contoh: `feat/tire-evaluation-engine`, `feat/inspection-pdf-report`).
- **Branch Perbaikan:** `fix/<deskripsi-singkat>` (contoh: `fix/psi-to-kpa-rounding`).
- **Format Commit (*Conventional Commits*):**
  - `feat(inspections): tambah kalkulasi otomatis kelayakan kedalaman tapak dan tekanan angin`
  - `fix(reports): perbaiki page-break tabel rincian ban pada layout cetak A4`
  - `test(evaluation): tambah unit test batas ambang sidewall benjol dan sobek`

---

## 6. Aturan Perilaku Agent & Standar Penulisan Kode

Setiap AI agent yang bekerja pada repositori ini **wajib mematuhi** aturan berikut tanpa pengecualian:

1. **Dilarang Menaruh Logika Kelayakan di Controller atau Blade:**
   - Perhitungan apakah tekanan angin atau kedalaman tapak memenuhi syarat wajib berada di `TireEvaluationService`. Blade hanya bertugas menampilkan status dan warna badge berdasarkan hasil evaluasi.
2. **Wajib Menggunakan `DB::transaction()` untuk Penyimpanan Pengujian:**
   - Penyimpanan ke tabel `inspections` dan seluruh baris `inspection_tire_items` wajib dibungkus dalam transaksi database atomik. Jika salah satu item ban gagal disimpan, seluruh sesi inspeksi harus di-*rollback*.
3. **Validasi Ganda (Klien & Server):**
   - Antarmuka Alpine.js pada `/inspections/create` dapat memberikan indikator pratinjau langsung saat petugas mengetik angka, tetapi **keputusan akhir yang disimpan ke database mutlak berasal dari evaluasi server-side PHP** untuk mencegah manipulasi payload HTTP.
4. **Penegakan Role-Based Access Control (RBAC) Ketat:**
   - Rute `/tire-standards` dan `/users` wajib dilindungi middleware `role:admin` sekaligus pemeriksaan di tingkat `Policy`. Petugas penguji tidak boleh mengakses endpoint mutasi standar kelayakan maupun manajemen user.
5. **Keamanan Aplikasi Web:**
   - Gunakan sintaks Blade `{{ $variable }}` secara default untuk mencegah XSS.
   - Wajib menyertakan token `@csrf` pada seluruh form mutasi data.
   - Gunakan Eloquent ORM / Query Builder berparameter untuk mencegah SQL Injection.
6. **Standar Cetak Laporan (`/inspections/{id}/report`):**
   - Halaman laporan harus terlihat bersih saat dicetak langsung dari browser (`Ctrl+P` / `@media print`) dengan menyembunyikan elemen navigasi (`sidebar`, `navbar`, tombol aksi `no-print`) dan mengatur ukuran kertas standar `A4 portrait`.
   - Ekspor PDF melalui DomPDF menggunakan template khusus (`resources/views/reports/pdf.blade.php`) yang kompatibel dengan CSS cetak tanpa bergantung pada JavaScript klien.
7. **Larangan Menghapus Data Historis Pengujian:**
   - Tidak boleh menyediakan fitur *hard delete* pada data inspeksi yang telah disahkan. Koreksi kesalahan administratif hanya dilakukan melalui mekanisme pencatatan audit atau inspeksi ulang yang tertaut ke kendaraan yang sama.

---

## 7. Strategi Pengujian Menyeluruh (*Testing Strategy*)

Sebelum fitur dinyatakan selesai, agent wajib memastikan seluruh lapisan pengujian berikut berjalan hijau (`php artisan test`):

### 7.1 Unit Testing (`tests/Unit`)
Fokus menguji fungsi murni tanpa ketergantungan HTTP:
- **`TireEvaluationServiceTest`:**
  - Menguji ban dengan semua parameter normal -> menghasilkan `LAYAK`.
  - Menguji kedalaman tapak tepat pada batas ambang minimum (`1.00 mm`) vs di bawah ambang (`0.99 mm` -> `TIDAK_LAYAK`).
  - Menguji tekanan angin di bawah batas minimum, di dalam rentang toleransi peringatan (`PERLU_PERHATIAN`), dan di atas batas maksimum.
  - Menguji kombinasi kondisi *sidewall* (`normal`, `retak`, `benjol`, `sobek`, `aus_tidak_merata`) dan memastikan aturan status terberat (*worst-case aggregation*) menentukan status akhir kendaraan (misal: 3 ban `LAYAK` + 1 ban `TIDAK_LAYAK` = kendaraan `TIDAK_LAYAK`).
- **`UnitConverterTest`:**
  - Menguji akurasi konversi `PSI` ke `kPa` dan sebaliknya hingga 2 angka desimal.

### 7.2 Feature Testing (`tests/Feature`)
Fokus menguji integrasi HTTP, validasi form, RBAC, dan persistensi MySQL:
- **Autentikasi & RBAC:** Memastikan `petugas` mendapat respons `403 Forbidden` saat mengakses `/tire-standards` dan `/users`, sedangkan `admin` mendapat `200 OK`. Memastikan akun dengan `is_active = false` ditolak saat login.
- **Alur Inspeksi End-to-End:** Mengirim payload POST ke `/inspections` untuk kendaraan berkonfigurasi 4 roda maupun 6 roda, memverifikasi tersimpannya `inspections`, `inspection_tire_items`, dan `standard_snapshot_json` di MySQL.
- **Validasi Input Negatif:** Menguji penolakan input nilai negatif pada tekanan angin/kedalaman tapak, kode posisi roda duplikat dalam satu inspeksi, atau ID kendaraan yang tidak terdaftar.
- **Laporan & PDF:** Memastikan `/inspections/{id}/report` dapat diakses dan endpoint unduh PDF mengembalikan header `application/pdf` yang valid.

### 7.3 Browser / E2E Testing (Laravel Dusk — Opsional pada Tahap QA)
- Mensimulasikan alur lengkap petugas: Login -> Pilih Kendaraan -> Isi Form 4 Ban -> Simpan -> Verifikasi Badge Status Kelayakan -> Buka Halaman Cetak Laporan.

---

## 8. Prosedur Pemeliharaan, Optimasi & Backup MySQL

Untuk menjamin keandalan operasional sistem informasi PKB dalam jangka panjang, terapkan prosedur berikut:

### 8.1 Strategi Backup & Pemulihan MySQL
1. **Backup Otomatis Harian (Full Dump):**
   - Dijadwalkan setiap hari pukul `01:00 WIB` melalui cron/Laravel Scheduler menggunakan `mysqldump --single-transaction --routines --triggers --hex-blob` ke direktori penyimpanan terenkripsi di luar folder publik web (`storage/backups/mysql/`).
2. **Kebijakan Retensi (*Retention Policy*):**
   - Simpan backup harian selama **14 hari terakhir**.
   - Simpan backup mingguan (setiap Minggu) selama **3 bulan**.
   - Simpan arsip backup bulanan selama **minimal 1 tahun** sesuai kebutuhan audit administrasi pengujian kendaraan.
3. **Uji Pemulihan (*Restore Drill*):**
   - Lakukan simulasi *restore* ke database staging secara berkala setiap bulan untuk memverifikasi integritas file `.sql.gz` dan konsistensi *foreign key*.

### 8.2 Optimasi Kinerja & Pemeliharaan Berkala
- **Indeks Database Terarah:** Pasang *composite index* pada `inspections (vehicle_id, inspected_at)`, `inspections (overall_status, inspected_at)`, dan `vehicles (test_number, plate_number)` untuk menjaga kecepatan kueri halaman `/dashboard` dan `/inspections` saat volume data mencapai ratusan ribu baris.
- **Pembersihan Sesi & Cache:** Jalankan `php artisan session:gc` dan rotasi log aplikasi (`LOG_CHANNEL=daily`) agar kapasitas penyimpanan server tetap terkendali.
- **Prosedur Migrasi Aman:** Pada lingkungan produksi, perubahan skema hanya boleh dilakukan melalui migrasi aditif (menambah kolom nullable atau tabel baru) dan didahului *snapshot backup* MySQL sebelum menjalankan `php artisan migrate --force`.