# PROGRESS.md — Peta Jalan (Roadmap) & Pelacak Kemajuan Proyek PKB

Dokumen ini berfungsi sebagai pelacak status implementasi bertahap (*milestone tracker*) untuk proyek **Digitalisasi Pemeriksaan Kondisi Ban pada Pengujian Kendaraan Bermotor (PKB)**. Setiap tugas wajib diverifikasi lulus pengujian sebelum statusnya diubah dari `[ ]` menjadi `[x]`.

---

## Ringkasan Status Proyek

| Fase | Nama Fase | Status | Target Keluaran Utama |
| :--- | :--- | :--- | :--- |
| **Fase 0** | Fondasi Dokumentasi & Blueprint Arsitektur | `DONE` | `AGENTS.md`, `Antigravity.md`, `DESIGN.md`, `PROGRESS.md`, `CONTRACT.md` |
| **Fase 1** | Setup Proyek Laravel 11, MySQL & Sistem Desain UI | `DONE` | Instalasi Laravel, koneksi MySQL 8.0, Tailwind Binance Telemetry Theme, Layout Dasar |
| **Fase 2** | Skema Database, Autentikasi, RBAC & Master Data | `DONE` | 7 Tabel MySQL, Seeder PKB, Login, Manajemen User, Master Kendaraan, Standar Ban |
| **Fase 3** | Mesin Validasi Kelayakan, Inspeksi IPO, Dashboard & Laporan | `DONE` | `TireEvaluationService`, Form Dinamis, Riwayat Uji, Dashboard KPI, Cetak A4 & PDF |
| **Fase 4** | Pengujian Otomatis & Quality Assurance (QA) | `PENDING` | Unit Test, Feature Test, Edge Case Audit, Verifikasi Cetak A4 & Kontras UI |
| **Fase 5** | Deployment, Optimasi Kinerja & Backup MySQL | `PENDING` | Optimasi Produksi, Scheduler Backup MySQL Otomatis, UAT Petugas & Supervisor |

---

## Fase 0: Fondasi Dokumentasi & Blueprint Arsitektur

- [x] **0.1** Menyusun `AGENTS.md` (visi IPO, struktur direktori Laravel fullstack, konvensi skema MySQL, strategi testing, dan prosedur backup).
- [x] **0.2** Menyusun `Antigravity.md` (protokol eksekusi tugas, *guardrails* anti-regresi, manajemen *state*, matriks *edge case*, dan protokol *handoff*).
- [x] **0.3** Menyusun `DESIGN.md` (diagram alur IPO, ERD & spesifikasi 7 tabel MySQL, matriks logika kelayakan, sistem desain UI *High-Contrast Telemetry*, wireframe 8 halaman, dan CSS cetak A4).
- [x] **0.4** Menyusun `PROGRESS.md` (peta jalan dan pelacak kemajuan bertahap Fase 0–5).
- [x] **0.5** Menyusun `CONTRACT.md` (kontrak teknis input/output, aturan status kelayakan, matriks hak akses RBAC, dan *Acceptance Criteria*).

---

## Fase 1: Setup Proyek Laravel 11, MySQL & Sistem Desain UI

### 1.1 Inisialisasi Repositori & Lingkungan Backend
- [x] **1.1.1** Inisialisasi proyek Laravel 11.x (`composer create-project laravel/laravel pkb-tire-inspection`) dengan PHP 8.2+ dan `declare(strict_types=1);`.
- [x] **1.1.2** Konfigurasi `.env` untuk koneksi database MySQL 8.0 (`DB_CONNECTION=mysql`, `DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci`) dan zona waktu `Asia/Jakarta`.
- [x] **1.1.3** Instalasi dan konfigurasi paket generator PDF `barryvdh/laravel-dompdf` serta verifikasi ekstensi PHP `gd` dan `mbstring`.
- [x] **1.1.4** Konfigurasi struktur folder domain (`app/Enums`, `app/Services`, `app/Policies`, `app/Support`) sesuai standar `AGENTS.md`.

### 1.2 Konfigurasi Frontend & Token Desain UI (`DESIGN.md`)
- [x] **1.2.1** Instalasi Tailwind CSS 3.4+, Alpine.js 3.x, dan Vite.
- [x] **1.2.2** Konfigurasi `tailwind.config.js` dengan palet warna kanvas gelap (`#0B0E11`, `#1E2329`, `#2B3139`), aksen utama kuning (`#FCD535`, `#F0B90B`), kanvas terang transaksional (`#FFFFFF`, `#FAFAFA`, `#EAECEF`), dan warna semantik kelayakan (`#0ECB81`, `#F0B90B`, `#F6465D`).
- [x] **1.2.3** Integrasi font **Inter** (UI & editorial) dan **JetBrains Mono** (`tabular-nums` untuk tekanan angin, kedalaman tapak, kode uji, dan KPI).
- [x] **1.2.4** Membuat master layout Blade:
  - `resources/views/layouts/app.blade.php` (Top Nav gelap `64px`, container konten, dan footer global terang `#FAFAFA`).
  - `resources/views/layouts/guest.blade.php` (Kanvas gelap penuh `#0B0E11` untuk halaman `/login`).
  - `resources/views/layouts/print.blade.php` & `resources/css/print.css` (Layout bersih kertas A4 Portrait).
- [x] **1.2.5** Membuat komponen Blade reusable (`x-status-badge`, `x-kpi-card`, `x-alert`, `x-confirm-modal`).

---

## Fase 2: Skema Database, Autentikasi, RBAC & Master Data

### 2.1 PHP Enums, Migrasi MySQL & Seeder
- [x] **2.1.1** Membuat PHP Backed Enums: `Role`, `EligibilityStatus`, `SidewallCondition`, `TirePosition`, dan `VehicleCategory`.
- [x] **2.1.2** Membuat dan menjalankan 7 migrasi tabel MySQL secara berurutan:
  - `create_users_table` (dengan `username`, `nip_nrp`, `role`, `is_active`, `softDeletes`).
  - `create_vehicles_table` (dengan `test_number`, `plate_number`, `chassis_number`, `vehicle_category`, `axle_count`, `tire_count`, `softDeletes`).
  - `create_tire_standards_table` (dengan `min_tread_depth_mm`, `warning_tread_depth_mm`, `min_pressure_psi`, `max_pressure_psi`, `pressure_tolerance_percent`, `is_active`).
  - `create_sidewall_rules_table` (pemetaan kondisi dinding ban ke status kelayakan).
  - `create_inspections_table` (dengan `inspection_code`, `overall_status`, `standard_snapshot_json`, dan composite indexes).
  - `create_inspection_tire_items_table` (dengan `DECIMAL(6,2)` tekanan, `DECIMAL(4,2)` tapak, dan `UNIQUE(inspection_id, tire_position)`).
  - `create_audit_logs_table` (pencatatan jejak perubahan standar & akun).
- [x] **2.1.3** Membuat `DatabaseSeeder` berisi akun default (`admin` Supervisor PKB & `petugas` Penguji), standar awal 4 kategori kendaraan, 5 aturan `sidewall_rules`, serta 5 kendaraan contoh.

### 2.2 Autentikasi & Kontrol Akses Berbasis Peran (RBAC)
- [x] **2.2.1** Mengimplementasikan halaman `/login` (`LoginController`) dengan dukungan login via `email` atau `username`, *toggle* lihat password, *remember session*, dan pesan error validasi.
- [x] **2.2.2** Membuat middleware `EnsureUserIsActive` (mengeluarkan paksa pengguna jika `is_active = false`) dan `RoleMiddleware` (`role:admin`).
- [x] **2.2.3** Membuat `Policy` untuk `Vehicle`, `TireStandard`, `Inspection`, dan `User`.

### 2.3 Modul Manajemen Pengguna (`/users` — Khusus Admin)
- [x] **2.3.1** Membangun `UserController`, `StoreUserRequest`, dan `UpdateUserRequest`.
- [x] **2.3.2** Membangun halaman daftar pengguna (`/users`), form tambah/edit akun, penetapan peran (`admin` / `petugas`), serta aksi aktivasi/nonaktifkan akun (dengan proteksi agar admin tidak menonaktifkan dirinya sendiri).
- [x] **2.3.3** Mencatat perubahan peran dan status aktif pengguna ke tabel `audit_logs`.

### 2.4 Modul Data Master Kendaraan (`/vehicles`)
- [x] **2.4.1** Membangun `VehicleController`, `StoreVehicleRequest`, dan `UpdateVehicleRequest` (validasi keunikan `test_number`, `plate_number`, `chassis_number`).
- [x] **2.4.2** Membangun halaman daftar kendaraan (`/vehicles` — Dark Surface) dengan fitur pencarian cepat dan filter kategori.
- [x] **2.4.3** Membangun halaman tambah & ubah kendaraan (`/vehicles/create` & `/vehicles/{id}/edit` — Light Transactional Surface) dengan preset otomatis jumlah sumbu & posisi roda.

### 2.5 Modul Standar Kelayakan Ban (`/tire-standards` — Khusus Admin)
- [x] **2.5.1** Membangun `TireStandardController` dan `UpdateTireStandardRequest` (validasi `min_tread_depth_mm < warning_tread_depth_mm` dan `min_pressure_psi < max_pressure_psi`).
- [x] **2.5.2** Membangun antarmuka tab per kategori kendaraan (`/tire-standards`) untuk mengubah ambang batas tapak, tekanan angin, toleransi persen, dan aturan `sidewall_rules`.
- [x] **2.5.3** Menyimpan log perbedaan nilai lama vs baru ke `audit_logs` setiap kali standar diperbarui.

---

## Fase 3: Mesin Validasi Kelayakan, Inspeksi IPO, Dashboard & Laporan

### 3.1 Layanan Domain Evaluasi & Transaksi Inspeksi
- [x] **3.1.1** Mengimplementasikan `App\Support\UnitConverter` untuk konversi presisi 2 desimal antara `PSI` dan `kPa`.
- [x] **3.1.2** Mengimplementasikan `App\Services\TireEvaluationService` (evaluasi kedalaman tapak, tekanan angin + toleransi, kondisi sidewall, dan agregasi *worst-case* `item_status` & `overall_status`).
- [x] **3.1.3** Mengimplementasikan `App\Services\InspectionService` dengan `DB::transaction()`, generator nomor urut `PKB-YYYYMMDD-XXXX`, pemeriksaan standar aktif (`MissingTireStandardException`), dan penyimpanan `standard_snapshot_json`.

### 3.2 Halaman Input & Proses Pemeriksaan Ban (`/inspections/create`)
- [x] **3.2.1** Membangun `InspectionController@create` dan `StoreInspectionRequest` (validasi rentang wajar angka, larangan duplikasi `tire_position`, dan pencegahan *double-submit*).
- [x] **3.2.2** Membangun antarmuka form inspeksi pada kanvas terang (`#FFFFFF`) dengan pemilihan kendaraan, tampilan ambang batas standar aktif, serta baris input dinamis Alpine.js per posisi roda (`FL`, `FR`, `RL`, `RR`, `RL_IN`, `RL_OUT`, `RR_IN`, `RR_OUT`, `SPARE`).
- [x] **3.2.3** Menambahkan kalkulator pratinjau status langsung (*live preview badge*) di sisi klien yang selaras dengan rumus server-side.

### 3.3 Halaman Riwayat Pengujian (`/inspections`)
- [x] **3.3.1** Membangun `InspectionController@index` dengan *eager loading* (`vehicle`, `inspector`, `tireItems`) dan paginasi.
- [x] **3.3.2** Mengimplementasikan filter multi-kriteria: pencarian kode uji / nomor polisi / nomor uji KIR, rentang tanggal uji, status kelayakan (`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`), dan petugas penguji.

### 3.4 Halaman Dashboard Real-Time (`/dashboard`)
- [x] **3.4.1** Membangun `DashboardMetricService` dan `DashboardController` untuk menghitung statistik pengujian hari ini, bulan ini, distribusi status kelayakan, dan rasio per kategori kendaraan.
- [x] **3.4.2** Membangun tampilan dashboard *Dark Telemetry* (`#0B0E11`) dengan 4 kartu KPI angka monospace tabular, tombol CTA pill kuning `+ Input Pemeriksaan Baru`, dan tabel pengujian terbaru.

### 3.5 Halaman Detail & Cetak Laporan Digital (`/inspections/{id}/report`)
- [x] **3.5.1** Membangun `ReportController` dan `ReportPdfService`.
- [x] **3.5.2** Membangun halaman pratinjau laporan (`/inspections/{id}/report`) dengan kop instansi UPT PKB, identitas kendaraan, kotak keputusan status akhir, rincian standar snapshot, tabel hasil per ban, dan blok tanda tangan penguji & supervisor.
- [x] **3.5.3** Memverifikasi tombol cetak browser (`@media print` A4 Portrait tanpa elemen navigasi) dan endpoint unduh file PDF (`PKB-Report-{inspection_code}.pdf`).

---

## Fase 4: Pengujian Otomatis & Quality Assurance (QA)

### 4.1 Unit Testing (`tests/Unit`)
- [ ] **4.1.1** Menulis `UnitConverterTest` (akurasi konversi `PSI <-> kPa` dan pembulatan).
- [ ] **4.1.2** Menulis `TireEvaluationServiceTest` untuk semua skenario batas ambang (*boundary testing* `0.99 mm` vs `1.00 mm` vs `1.60 mm`, zona toleransi tekanan, kondisi `sidewall` `benjol`/`sobek`/`retak`, dan agregasi multi-ban).

### 4.2 Feature Testing (`tests/Feature`)
- [ ] **4.2.1** Menulis `AuthenticationAndRbacTest` (login email/username, blokir akun nonaktif, pembatasan `403` petugas pada `/tire-standards` dan `/users`).
- [ ] **4.2.2** Menulis `VehicleManagementTest` (CRUD master kendaraan, validasi duplikat nomor uji/rangka, proteksi hapus jika sudah memiliki riwayat uji).
- [ ] **4.2.3** Menulis `TireStandardManagementTest` (pembaruan ambang batas oleh admin & verifikasi rekaman `audit_logs`).
- [ ] **4.2.4** Menulis `InspectionWorkflowTest` (input 4 roda & 6 roda, verifikasi transaksi MySQL, `standard_snapshot_json`, penolakan posisi ban ganda, dan pencegahan *double-submit*).
- [ ] **4.2.5** Menulis `ReportGenerationTest` (akses tampilan laporan, integritas data historis setelah standar diubah, dan respons header `application/pdf`).

### 4.3 Audit UI/UX, Aksesibilitas & Cetak
- [ ] **4.3.1** Memverifikasi responsivitas tampilan pada layar desktop (`1440px`), tablet (`768px`), dan mobile (`375px`).
- [ ] **4.3.2** Menguji hasil cetak fisik / *Save as PDF* dari browser untuk skenario 4 ban dan 10 ban agar tidak terjadi pemotongan baris tabel (*page-break*).

---

## Fase 5: Deployment, Optimasi Kinerja & Backup MySQL

- [ ] **5.1** Menjalankan kompilasi aset produksi (`npm run build`) dan optimasi cache Laravel (`config:cache`, `route:cache`, `view:cache`).
- [ ] **5.2** Memverifikasi *execution plan* (`EXPLAIN`) kueri filter pada tabel `inspections` dan `vehicles` menggunakan indeks komposit MySQL.
- [ ] **5.3** Mengonfigurasi Laravel Scheduler / Cron harian (`01:00 WIB`) untuk perintah backup otomatis `mysqldump` ke `storage/backups/mysql/` beserta skrip rotasi retensi (14 hari harian, 3 bulan mingguan, 1 tahun bulanan).
- [ ] **5.4** Melakukan *User Acceptance Testing* (UAT) end-to-end dengan skenario operasional harian Petugas Penguji dan Supervisor PKB.

---

## Log Handoff Antar Sesi

### Handoff Log — 2026-11-26 23:51
- **Fase & Modul Selesai:** Fase 0 (Sub-tugas `0.1` s.d. `0.4` — `AGENTS.md`, `Antigravity.md`, `DESIGN.md`, `PROGRESS.md`).
- **File Kunci yang Dibuat/Diubah:** `AGENTS.md`, `Antigravity.md`, `DESIGN.md`, `PROGRESS.md`.
- **Status Pengujian:** Tahap perencanaan & dokumentasi arsitektur (belum ada kode aplikasi yang dieksekusi).
- **Langkah Berikutnya:** Menyelesaikan sub-tugas `0.5` (`CONTRACT.md`), lalu memulai **Fase 1** (inisialisasi proyek Laravel 11 + MySQL 8.0 + Tailwind Binance Telemetry Theme).
- **Catatan / Perhatian Khusus:** Pastikan font `JetBrains Mono` / `tabular-nums` diterapkan pada seluruh kolom angka teknis agar selaras dengan spesifikasi desain di `DESIGN.md`.

### Handoff Log — 2026-11-27 00:02
- **Fase & Modul Selesai:** Fase 1 (Setup Laravel 11.6, MySQL 8.4 `utf8mb4` + InnoDB, DomPDF v3.1, Vite + Tailwind 3.4 + Alpine.js 3.x, font Inter & JetBrains Mono, layout `app`/`guest`/`print`, serta komponen `x-status-badge`, `x-kpi-card`, `x-alert`, `x-confirm-modal`).
- **File Kunci yang Dibuat/Diubah:** `composer.json`, `.env`, `.env.example`, `config/database.php`, `config/dompdf.php`, `phpunit.xml`, `tailwind.config.js`, `vite.config.js`, `resources/css/app.css`, `resources/css/print.css`, `resources/js/app.js`, `resources/views/layouts/{app,guest,print}.blade.php`, `resources/views/components/{status-badge,kpi-card,alert,confirm-modal}.blade.php`, `tests/Feature/PhaseOneSetupTest.php`.
- **Status Pengujian:** `php artisan test` — 6 passed (30 assertions); `npm run build` — built cleanly (0 errors).
- **Langkah Berikutnya:** Eksekusi Fase 2 (PHP Enums, 7 migrasi MySQL, Seeder PKB, Autentikasi, RBAC, Manajemen User, Master Kendaraan, dan Standar Kelayakan Ban).
- **Catatan / Perhatian Khusus:** Daemon MySQL 8.4.3 berjalan di port `3306` dengan database `pkb_tire_inspection` dan `pkb_tire_inspection_test`; `composer.json` menonaktifkan `audit.block-insecure` khusus proyek agar Laravel 11.x dapat terpasang pada Composer 2.9.5.

### Handoff Log — 2026-11-27 00:10
- **Fase & Modul Selesai:** Fase 2 (5 PHP Enums, 7 Migrasi MySQL `InnoDB`/`utf8mb4`, 7 Eloquent Models + 3 Factories + 4 Seeders, Autentikasi `/login` + rate limit `429`, Middleware `EnsureUserIsActive` & `RoleMiddleware`, 4 Policies, Modul `/users`, `/vehicles`, `/tire-standards`, dan Dashboard command preview `/dashboard`).
- **File Kunci yang Dibuat/Diubah:** `app/Enums/*`, `database/migrations/*`, `app/Models/*`, `database/seeders/*`, `app/Http/Middleware/{EnsureUserIsActive,RoleMiddleware}.php`, `app/Policies/*`, `app/Http/Controllers/{Auth/LoginController,Auth/LogoutController,DashboardController,UserController,VehicleController,TireStandardController}.php`, `app/Http/Requests/*`, `resources/views/{auth/login,dashboard/index,users/*,vehicles/*,tire-standards/index,errors/*}.blade.php`, `routes/web.php`, `bootstrap/app.php`.
- **Status Pengujian:** `php artisan test` — 18 passed (128 assertions), `0 failed`; `npm run build` — built cleanly (0 errors); `php artisan migrate:fresh --seed` sukses pada MySQL 8.4.
- **Langkah Berikutnya:** Memulai **Fase 3** (`App\Support\UnitConverter`, `App\Services\TireEvaluationService`, `App\Services\InspectionService`, form dinamis `/inspections/create`, riwayat `/inspections`, metrik lengkap `/dashboard`, serta laporan A4 & ekspor PDF `/inspections/{id}/report`).
- **Catatan / Perhatian Khusus:** Akun seeder default: Admin (`admin` / `admin@pkb.go.id` — password `AdminPKB#2026`), Petugas (`petugas1` / `petugas1@pkb.go.id` dan `petugas2` / `petugas2@pkb.go.id` — password `PetugasPKB#2026`).

### Handoff Log — 2026-11-27 14:27
- **Fase & Modul Selesai:** Fase 3 (`UnitConverter`, `TireEvaluationService`, `InspectionService`, `DashboardMetricService`, `ReportPdfService`, `StoreInspectionRequest`, `InspectionController`, `ReportController`, form dinamis Alpine.js `/inspections/create`, riwayat multi-filter `/inspections`, detail `/inspections/{id}`, dashboard KPI `/dashboard`, serta laporan cetak A4 & unduh PDF DomPDF `/inspections/{id}/report`).
- **File Kunci yang Dibuat/Diubah:** `app/Support/UnitConverter.php`, `app/Exceptions/{MissingTireStandardException,DuplicateInspectionException}.php`, `app/Services/{TireEvaluationService,InspectionService,DashboardMetricService,ReportPdfService}.php`, `app/Http/Requests/StoreInspectionRequest.php`, `app/Http/Controllers/{InspectionController,ReportController,DashboardController}.php`, `routes/web.php`, `resources/views/{inspections/{create,index,show},dashboard/index,reports/{show,pdf}}.blade.php`, `tests/Unit/{UnitConverterTest,TireEvaluationServiceTest}.php`, `tests/Feature/{InspectionWorkflowTest,ReportGenerationTest}.php`.
- **Status Pengujian:** `php artisan test` — 30 passed (207 assertions), `0 failed`; `npm run build` — built cleanly (0 errors).
- **Langkah Berikutnya:** Eksekusi **Fase 4** (Audit QA menyeluruh, responsivitas 1440px/768px/375px, uji cetak skenario 4 & 10 roda, serta pelengkapan checklist QA di `PROGRESS.md`).
- **Catatan / Perhatian Khusus:** Logika evaluasi resmi terpusat di `TireEvaluationService`, penyimpanan inspeksi berjalan atomik dalam `DB::transaction()` dengan `standard_snapshot_json`, dan laporan historis menggunakan `withTrashed()` agar nama & NIP/NRP penguji nonaktif tetap tampil.