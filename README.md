# Sistem Informasi Digitalisasi Pemeriksaan Kondisi Ban (PKB)

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4%2B-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=black)
![DomPDF](https://img.shields.io/badge/PDF_Engine-DomPDF-D9383A?style=flat-square)

**Sistem Informasi Digitalisasi Pemeriksaan Kondisi Ban pada Pengujian Kendaraan Bermotor (PKB)** adalah aplikasi web *enterprise* berbasis **Laravel 11 Fullstack** dan **MySQL 8.0** yang dirancang untuk mentransformasi proses inspeksi fisik ban kendaraan bermotor dari pencatatan manual menjadi alur kerja digital yang terukur, deterministik, dan dapat diaudit (*auditable*).

Sistem ini mengevaluasi parameter teknis setiap roda kendaraan secara otomatis terhadap standar kelayakan aktif di basis data, menyimpan *historical snapshot* regulasi pada setiap sesi pengujian, serta menghasilkan laporan resmi terstandar siap cetak (**ISO A4 Portrait**) dan dokumen **PDF**.

---

## Daftar Isi

- [1. Arsitektur Sistem & Alur Input–Proses–Output (IPO)](#1-arsitektur-sistem--alur-inputprosesoutput-ipo)
- [2. Fitur Utama & Matriks Hak Akses (RBAC)](#2-fitur-utama--matriks-hak-akses-rbac)
- [3. Logika Mesin Evaluasi Kelayakan Ban](#3-logika-mesin-evaluasi-kelayakan-ban)
- [4. Tech Stack & Sistem Desain Antarmuka](#4-tech-stack--sistem-desain-antarmuka)
- [5. Struktur Direktori Proyek](#5-struktur-direktori-proyek)
- [6. Skema Basis Data MySQL](#6-skema-basis-data-mysql)
- [7. Prasyarat & Panduan Instalasi Lokal](#7-prasyarat--panduan-instalasi-lokal)
- [8. Akun Uji Bawaan (Database Seeder)](#8-akun-uji-bawaan-database-seeder)
- [9. Pengujian Otomatis (Automated Testing)](#9-pengujian-otomatis-automated-testing)
- [10. Dokumentasi Arsitektur & Kontrak Teknis](#10-dokumentasi-arsitektur--kontrak-teknis)

---

## 1. Arsitektur Sistem & Alur Input–Proses–Output (IPO)

Aplikasi dibangun menggunakan pola **Service-Oriented Modular Monolith** dengan pemisahan lapisan tanggung jawab yang ketat (`Blade/Alpine UI` $\rightarrow$ `Controller & FormRequest` $\rightarrow$ `Domain Services` $\rightarrow$ `Eloquent ORM` $\rightarrow$ `MySQL`).

```text
+-----------------------------------------------------------------------------------+
|                                1. INPUT LAYER                                     |
|  • Data Master Kendaraan (/vehicles): No. Uji KIR, No. Polisi, No. Rangka, Roda   |
|  • Standar Aktif (/tire-standards): Batas Tapak (mm), Tekanan (PSI), Sidewall     |
|  • Form Inspeksi (/inspections/create): Pengukuran per posisi roda + catatan      |
+-----------------------------------------+-----------------------------------------+
                                          |
                                          v
+-----------------------------------------------------------------------------------+
|                                2. PROCESS LAYER                                   |
|  • StoreInspectionRequest : Validasi tipe, rentang wajar, & anti-duplikasi ban    |
|  • TireEvaluationService  : Konversi PSI <-> kPa, evaluasi 3 parameter, &         |
|                             agregasi status terberat (worst-case precedence)      |
|  • InspectionService      : DB::transaction() atomik + penyimpanan salinan        |
|                             standar aktif (standard_snapshot_json) ke MySQL       |
+-----------------------------------------+-----------------------------------------+
                                          |
                                          v
+-----------------------------------------------------------------------------------+
|                                3. OUTPUT LAYER                                    |
|  • Penetapan Status Otomatis : LAYAK | PERLU_PERHATIAN | TIDAK_LAYAK              |
|  • Dashboard Real-Time (/dashboard) : KPI statistik tabular & pengujian terbaru   |
|  • Riwayat & Audit (/inspections) : Pencarian & filter multi-kriteria             |
|  • Laporan Digital Resmi (/inspections/{id}/report) : Cetak A4 & Ekspor PDF       |
+-----------------------------------------------------------------------------------+
```

---

## 2. Fitur Utama & Matriks Hak Akses (RBAC)

Sistem menerapkan kontrol akses berbasis peran (*Role-Based Access Control*) yang ditegakkan melalui middleware (`EnsureUserIsActive`, `RoleMiddleware`) serta Laravel `Policy`.

### 2.1 Ringkasan Kapabilitas Peran
* **Petugas Penguji (`petugas`):**
  * Mengelola data master kendaraan (`No. Uji KIR`, `No. Polisi`, `No. Rangka`, kategori kendaraan, dan konfigurasi sumbu/jumlah roda).
  * Melakukan sesi pemeriksaan fisik ban dinamis sesuai jumlah roda kendaraan (`FL`, `FR`, `RL`, `RR`, ganda dalam/luar, serta ban cadangan `SPARE`) dengan dukungan satuan `PSI` maupun `kPa` dan pratinjau status langsung (*live preview*).
  * Menelusuri riwayat pengujian dan mencetak/mengunduh laporan hasil pemeriksaan dalam format A4 atau PDF.
* **Admin / Supervisor PKB (`admin`):**
  * Memiliki seluruh hak akses operasional Petugas Penguji.
  * Mengatur ambang batas standar kelayakan ban per kategori kendaraan (`mobil_penumpang`, `bus`, `mobil_barang`, `kereta_gandengan`) dan pemetaan dampak kondisi *sidewall*, lengkap dengan pencatatan riwayat perubahan ke `audit_logs`.
  * Mengelola akun pengguna, menetapkan peran, serta mengaktifkan atau menonaktifkan akses petugas secara *real-time*.
  * Memantau metrik performa pengujian dan distribusi kelayakan pada Dashboard.

### 2.2 Matriks Otorisasi Endpoint

| Modul / Fitur | Endpoint Utama | Petugas (`petugas`) | Admin / Supervisor (`admin`) |
| :--- | :--- | :---: | :---: |
| **Autentikasi & Sesi** | `/login`, `/logout` | Diizinkan | Diizinkan |
| **Dashboard Statistik** | `/dashboard` | Diizinkan | Diizinkan |
| **Lihat, Tambah & Ubah Kendaraan** | `/vehicles`, `/vehicles/create`, `/vehicles/{id}/edit` | Diizinkan | Diizinkan |
| **Hapus Master Kendaraan (Soft Delete)** | `DELETE /vehicles/{id}` | Ditolak (`403`) | Diizinkan *(jika belum ada riwayat uji)* |
| **Konfigurasi Standar Kelayakan Ban** | `/tire-standards` | Ditolak (`403`) | Diizinkan |
| **Input & Simpan Pemeriksaan Ban** | `/inspections/create`, `POST /inspections` | Diizinkan | Diizinkan |
| **Riwayat & Detail Pengujian** | `/inspections`, `/inspections/{id}` | Diizinkan | Diizinkan |
| **Laporan Cetak A4 & Unduh PDF** | `/inspections/{id}/report`, `/inspections/{id}/report/pdf` | Diizinkan | Diizinkan |
| **Manajemen Akun Pengguna** | `/users` | Ditolak (`403`) | Diizinkan |

---

## 3. Logika Mesin Evaluasi Kelayakan Ban

Seluruh kalkulasi kelayakan dijalankan secara deterministik di sisi server melalui `App\Services\TireEvaluationService` menggunakan presisi desimal tinggi:

| Parameter Evaluasi | Status `LAYAK` (Bobot 1) | Status `PERLU_PERHATIAN` (Bobot 2) | Status `TIDAK_LAYAK` (Bobot 3) |
| :--- | :--- | :--- | :--- |
| **Kedalaman Tapak (`mm`)** | $\text{depth} \ge T_{\text{warn}}$ | $T_{\min} \le \text{depth} < T_{\text{warn}}$ | $\text{depth} < T_{\min}$ |
| **Tekanan Angin (`PSI`)** | $P_{\min} \le \text{psi} \le P_{\max}$ | Berada pada zona toleransi ($\%$) di bawah $P_{\min}$ atau di atas $P_{\max}$ | Di luar batas bawah maupun batas atas zona toleransi |
| **Kondisi Dinding (*Sidewall*)** | `normal` | `retak` (halus), `aus_tidak_merata` | `benjol` (*bulging*), `sobek` hingga kawat |

* **Agregasi Dominasi (*Worst-Case Precedence*):** Status individu ban ditentukan oleh skor tertinggi dari ketiga parameter di atas. Status keseluruhan kendaraan (`overall_status`) ditentukan oleh status terparah dari seluruh ban yang diperiksa—satu ban berstatus `TIDAK_LAYAK` otomatis menetapkan status akhir pengujian kendaraan menjadi `TIDAK_LAYAK`.
* **Integritas Audit (*Historical Snapshot*):** Setiap transaksi pengujian menyalin parameter standar yang berlaku saat itu ke kolom `standard_snapshot_json`. Perubahan standar oleh Admin di kemudian hari tidak akan mengubah keabsahan hasil pada laporan historis yang sudah terbit.

---

## 4. Tech Stack & Sistem Desain Antarmuka

| Lapisan | Teknologi | Spesifikasi & Peran |
| :--- | :--- | :--- |
| **Backend** | PHP `8.2+` (`strict_types=1`), Laravel `11.x` | Routing, Eloquent ORM, FormRequest Validation, Policies, Blade Engine |
| **Database** | MySQL `8.0+` (`InnoDB`, `utf8mb4_unicode_ci`) | Penyimpanan relasional transaksional ACID dengan presisi `DECIMAL` |
| **Frontend** | Tailwind CSS `3.4+`, Alpine.js `3.x`, Vite | *Dual-Surface UI* (Dark Telemetry `#0B0E11` & Light Transactional `#FFFFFF`) |
| **Tipografi** | Inter & JetBrains Mono (`tabular-nums`) | Keterbacaan tinggi untuk angka tekanan angin, kedalaman alur, dan KPI |
| **Dokumen & Cetak** | `barryvdh/laravel-dompdf` & `@media print` | Rendering laporan resmi standar ISO A4 Portrait tanpa artefak navigasi |

---

## 5. Struktur Direktori Proyek

```text
├── app/
│   ├── Enums/                  # Role, EligibilityStatus, SidewallCondition, TirePosition, VehicleCategory
│   ├── Exceptions/             # MissingTireStandardException
│   ├── Http/
│   │   ├── Controllers/        # Dashboard, Vehicle, TireStandard, Inspection, Report, User, Auth
│   │   ├── Middleware/         # EnsureUserIsActive, RoleMiddleware
│   │   └── Requests/           # FormRequest validasi ketat sisi server
│   ├── Models/                 # User, Vehicle, TireStandard, SidewallRule, Inspection, InspectionTireItem, AuditLog
│   ├── Policies/               # Otorisasi granular per model
│   ├── Services/               # TireEvaluationService, InspectionService, DashboardMetricService, ReportPdfService
│   └── Support/                # UnitConverter (konversi presisi PSI <-> kPa)
├── database/
│   ├── factories/              # Factory model untuk testing otomatis
│   ├── migrations/             # Skema 7 tabel MySQL berurutan dengan composite indexes
│   └── seeders/                # DatabaseSeeder (akun default, standar 4 kategori, sidewall rules, kendaraan contoh)
├── resources/
│   ├── css/                    # app.css (Tailwind) & print.css (aturan cetak ISO A4)
│   ├── js/                     # app.js (inisialisasi Alpine.js)
│   └── views/                  # layouts (app, guest, print), components reusable, & halaman modul
├── routes/
│   └── web.php                 # Definisi rute terproteksi middleware auth, active, & role
└── tests/
    ├── Unit/                   # UnitConverterTest, TireEvaluationServiceTest
    └── Feature/                # AuthenticationAndRbacTest, VehicleManagementTest, TireStandardManagementTest, InspectionWorkflowTest, ReportGenerationTest
```

---

## 6. Skema Basis Data MySQL

Basis data menggunakan mesin penyimpanan `InnoDB` dengan tipe data presisi (`DECIMAL(6,2)` untuk tekanan angin dan `DECIMAL(4,2)` untuk kedalaman tapak) serta pembatasan *foreign key* `RESTRICT` pada data historis:

1. `users` — Data akun penguji & supervisor, NIP/NRP, peran (`admin`, `petugas`), status aktif, dan *soft deletes*.
2. `vehicles` — Data induk kendaraan dengan indeks unik pada `test_number` (No. Uji KIR), `plate_number` (TNKB), dan `chassis_number` (No. Rangka).
3. `tire_standards` — Parameter ambang batas kelayakan per kategori kendaraan beserta referensi pengubah terakhir.
4. `sidewall_rules` — Pemetaan kondisi fisik dinding samping ban terhadap status hasil evaluasi.
5. `inspections` — Header sesi pengujian kendaraan (`PKB-YYYYMMDD-XXXX`), status akhir, dan `standard_snapshot_json`.
6. `inspection_tire_items` — Detail pengukuran per posisi ban (`UNIQUE(inspection_id, tire_position)`).
7. `audit_logs` — Jejak audit perubahan standar kelayakan dan status akun pengguna (`old_values` vs `new_values`).

---

## 7. Prasyarat & Panduan Instalasi Lokal

### 7.1 Prasyarat Lingkungan
* **PHP** versi `8.2` atau lebih baru (dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `dom`, `fileinfo`, `openssl`, `xml`).
* **Composer** versi `2.x`.
* **Node.js** versi `18.x` / `20.x` dan **NPM**.
* **MySQL Server** versi `8.0+` (atau MariaDB `10.6+`).

### 7.2 Langkah Instalasi

1. **Clone Repositori**
   ```bash
   git clone [https://github.com/AdnNyx/ClientProject-1.git](https://github.com/AdnNyx/ClientProject-1.git)
   cd ClientProject-1
   ```

2. **Instal Dependensi Backend & Frontend**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buka file `.env` dan sesuaikan koneksi database MySQL Anda:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pkb_tire_inspection
   DB_USERNAME=root
   DB_PASSWORD=
   DB_CHARSET=utf8mb4
   DB_COLLATION=utf8mb4_unicode_ci
   ```

4. **Siapkan Basis Data MySQL**
   Buat database kosong bernama `pkb_tire_inspection` di MySQL, lalu jalankan migrasi tabel beserta data awal (*seeder*):
   ```bash
   php artisan migrate --seed
   ```

5. **Kompilasi Aset & Jalankan Server Lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka browser dan akses **`http://127.0.0.1:8000`**.

---

## 8. Akun Uji Bawaan (Database Seeder)

Setelah menjalankan `php artisan migrate --seed`, akun berikut tersedia untuk pengujian sistem:

| Peran | Nama Lengkap | Username | Email | Password Default |
| :--- | :--- | :--- | :--- | :--- |
| **Admin / Supervisor PKB** | Supervisor UPT PKB | `admin` | `admin@pkb.go.id` | `password` *(cek `DatabaseSeeder.php`)* |
| **Petugas Penguji 1** | Budi Santoso | `petugas1` | `petugas1@pkb.go.id` | `password` *(cek `DatabaseSeeder.php`)* |
| **Petugas Penguji 2** | Siti Rahmawati | `petugas2` | `petugas2@pkb.go.id` | `password` *(cek `DatabaseSeeder.php`)* |

---

## 9. Pengujian Otomatis (Automated Testing)

Proyek ini dilengkapi rangkaian *Unit Test* dan *Feature Test* untuk memverifikasi akurasi perhitungan ambang batas ban, konversi satuan, aturan RBAC, transaksi atomik, dan pembuatan laporan PDF:

```bash
php artisan test
```

---

## 10. Dokumentasi Arsitektur & Kontrak Teknis

Seluruh pedoman pengembangan, aturan anti-regresi, dan spesifikasi kontrak sistem terdokumentasi lengkap pada repositori ini:
* [`AGENTS.md`](AGENTS.md) — Standar rekayasa perangkat lunak, struktur modul, konvensi MySQL, dan prosedur backup.
* [`Antigravity.md`](Antigravity.md) — Protokol operasional, *guardrails* anti-regresi, dan matriks penanganan *edge case*.
* [`DESIGN.md`](DESIGN.md) — Blueprint arsitektur IPO, ERD MySQL, matriks evaluasi ban, dan sistem desain antarmuka.
* [`PROGRESS.md`](PROGRESS.md) — Peta jalan pengembangan bertahap dan catatan *handoff*.
* [`CONTRACT.md`](CONTRACT.md) — Kontrak validasi input/output, matriks RBAC, dan *Acceptance Criteria* tiap fitur.
