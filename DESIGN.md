# DESIGN.md — Arsitektur Sistem, Skema MySQL & Desain Antarmuka Digitalisasi Pemeriksaan Kondisi Ban (PKB)

Dokumen ini menjabarkan cetak biru (*blueprint*) teknis dan visual untuk sistem informasi **Digitalisasi Pemeriksaan Kondisi Ban pada Pengujian Kendaraan Bermotor (PKB)** menggunakan **Laravel 11 Fullstack**, **MySQL 8.0**, **Alpine.js**, dan **Tailwind CSS**.

---

## 1. Arsitektur Sistem & Alur Data Input–Proses–Output (IPO)

### 1.1 Diagram Alur End-to-End (IPO)

```text
+-----------------------------------------------------------------------------------+
|                                1. INPUT LAYER                                     |
|  - Master Kendaraan (/vehicles): No. Uji KIR, No. Pol, No. Rangka, Kategori, Roda |
|  - Standar Aktif (/tire-standards): Min Tapak (mm), Min-Max Tekanan (PSI), Sidewall|
|  - Form Inspeksi (/inspections/create): Tekanan, Kedalaman Tapak, Kondisi Sidewall|
+-----------------------------------------+-----------------------------------------+
                                          |
                                          v
+-----------------------------------------------------------------------------------+
|                                2. PROCESS LAYER                                   |
|  [StoreInspectionRequest] -> Validasi tipe data, batas wajar, & anti-duplikat ban |
|            |                                                                      |
|            v                                                                      |
|  [TireEvaluationService]  -> Konversi satuan (PSI <-> kPa)                        |
|                           -> Evaluasi per parameter terhadap standar kategori     |
|                           -> Agregasi status terberat per roda & per kendaraan    |
|            |                                                                      |
|            v                                                                      |
|  [InspectionService]      -> DB::transaction(): Simpan header + item ban +        |
|                              salinan snapshot standar aktif ke MySQL              |
+-----------------------------------------+-----------------------------------------+
                                          |
                                          v
+-----------------------------------------------------------------------------------+
|                                3. OUTPUT LAYER                                    |
|  - Status Kelayakan Otomatis: LAYAK | PERLU_PERHATIAN | TIDAK_LAYAK + Alasan      |
|  - Dashboard Real-Time (/dashboard): KPI pengujian, rasio kelayakan, log terbaru  |
|  - Riwayat & Audit (/inspections): Pencarian & filter histori terstruktur         |
|  - Laporan Digital Resmi (/inspections/{id}/report): Cetak A4 & Ekspor PDF        |
+-----------------------------------------------------------------------------------+
```

### 1.2 Alur Request-Response Lapisan Laravel
1. **HTTP Routing (`routes/web.php`):** Memilah rute tamu (`/login`), rute terautentikasi umum (`/dashboard`, `/vehicles`, `/inspections`, `/inspections/{id}/report`), dan rute khusus supervisor (`middleware(['auth', 'active', 'role:admin'])` untuk `/tire-standards` dan `/users`).
2. **Validation & Authorization (`FormRequest` & `Policy`):** Memvalidasi struktur input sebelum menyentuh lapisan domain.
3. **Domain Services (`app/Services/`):** Menjalankan logika bisnis murni (`TireEvaluationService`) dan persistensi transaksional (`InspectionService`).
4. **Presentation (`resources/views/`):** Merender antarmuka Blade dengan Tailwind CSS dan interaktivitas lokal Alpine.js.

---

## 2. Rancangan Skema & Relasi Database MySQL 8.0

### 2.1 Diagram Relasi Entitas (ERD)

```text
+------------------+       1:N       +-----------------------+
|      users       |---------------->|      inspections      |
+------------------+                 +-----------------------+
| PK id            |                 | PK id                 |
|    name          |                 | UK inspection_code    |
| UK username      |                 | FK vehicle_id --------+----+
| UK email         |                 | FK inspector_id       |    |
|    nip_nrp       |                 |    inspected_at       |    |
|    role          |                 |    overall_status     |    |
|    is_active     |                 |    summary_notes      |    |
+------------------+                 |    standard_snapshot  |    |
         |                           +-----------------------+    |
         | 1:N                                   |                |
         v                                       | 1:N            |
+------------------+                             v                |
|    audit_logs    |                 +-----------------------+    |
+------------------+                 | inspection_tire_items |    |
| PK id            |                 +-----------------------+    |
| FK user_id       |                 | PK id                 |    |
|    action        |                 | FK inspection_id      |    |
|    target_type   |                 |    tire_position      |    |
|    target_id     |                 |    pressure_psi       |    |
|    old_values    |                 |    pressure_kpa       |    |
|    new_values    |                 |    tread_depth_mm     |    |
+------------------+                 |    sidewall_condition |    |
                                     |    item_status        |    |
+------------------+                 |    evaluation_notes   |    |
|  tire_standards  |                 +-----------------------+    |
+------------------+                                              |
| PK id            |                 +-----------------------+    |
|    vehicle_cat   |                 |       vehicles        |<---+
|    min_tread_mm  |                 +-----------------------+
|    warn_tread_mm |                 | PK id                 |
|    min_press_psi |                 | UK test_number (KIR)  |
|    max_press_psi |                 | UK plate_number       |
|    tol_percent   |                 | UK chassis_number     |
|    is_active     |                 |    vehicle_category   |
| FK updated_by    |                 |    brand, model, year |
+------------------+                 |    axle_count         |
                                     |    tire_count         |
+------------------+                 +-----------------------+
|  sidewall_rules  |
+------------------+
| PK id            |
| UK condition_code|
|    label         |
|    result_status |
|    description   |
+------------------+
```

### 2.2 Spesifikasi Detail Tabel MySQL

#### 1. Tabel `users`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID unik pengguna |
| `name` | `VARCHAR(120)` | `NOT NULL` | Nama lengkap petugas / supervisor |
| `username` | `VARCHAR(50)` | `UNIQUE, NOT NULL` | Username untuk login |
| `email` | `VARCHAR(120)` | `UNIQUE, NOT NULL` | Email resmi pengguna |
| `nip_nrp` | `VARCHAR(30)` | `NULLABLE, INDEX` | Nomor Induk Pegawai / NRP penguji |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash Bcrypt password |
| `role` | `ENUM('admin','petugas')` | `NOT NULL, DEFAULT 'petugas'` | Hak akses sistem |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT 1` | Status aktif akun |
| `remember_token` | `VARCHAR(100)` | `NULLABLE` | Token *remember session* |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan & pembaruan |
| `deleted_at` | `TIMESTAMP` | `NULLABLE` | *Soft delete* agar relasi uji aman |

#### 2. Tabel `vehicles`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID unik kendaraan |
| `test_number` | `VARCHAR(40)` | `UNIQUE, NOT NULL` | Nomor Uji Berkala (KIR) |
| `plate_number` | `VARCHAR(20)` | `UNIQUE, NOT NULL` | Nomor Registrasi Kendaraan (TNKB) |
| `chassis_number` | `VARCHAR(50)` | `UNIQUE, NOT NULL` | Nomor Rangka (VIN) |
| `vehicle_category` | `ENUM('mobil_penumpang','bus','mobil_barang','kereta_gandengan')` | `NOT NULL, INDEX` | Kategori kendaraan PKB |
| `brand` | `VARCHAR(60)` | `NOT NULL` | Merek kendaraan (misal: Hino, Mitsubishi) |
| `model` | `VARCHAR(80)` | `NOT NULL` | Tipe/model kendaraan |
| `manufacture_year` | `SMALLINT UNSIGNED` | `NOT NULL` | Tahun pembuatan |
| `axle_count` | `TINYINT UNSIGNED` | `NOT NULL, DEFAULT 2` | Jumlah sumbu roda (2, 3, 4) |
| `tire_count` | `TINYINT UNSIGNED` | `NOT NULL, DEFAULT 4` | Jumlah ban utama terpasang (4, 6, 10) |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan & pembaruan |
| `deleted_at` | `TIMESTAMP` | `NULLABLE` | *Soft delete* |

#### 3. Tabel `tire_standards`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID aturan standar |
| `vehicle_category` | `ENUM('mobil_penumpang','bus','mobil_barang','kereta_gandengan')` | `NOT NULL, INDEX` | Kategori kendaraan target |
| `min_tread_depth_mm` | `DECIMAL(4,2)` | `NOT NULL` | Ambang batas mutlak kedalaman alur (default `1.00` mm) |
| `warning_tread_depth_mm` | `DECIMAL(4,2)` | `NOT NULL` | Ambang peringatan dini tapak (default `1.60` mm) |
| `min_pressure_psi` | `DECIMAL(6,2)` | `NOT NULL` | Tekanan angin minimum ideal (PSI) |
| `max_pressure_psi` | `DECIMAL(6,2)` | `NOT NULL` | Tekanan angin maksimum ideal (PSI) |
| `pressure_tolerance_percent` | `DECIMAL(5,2)` | `NOT NULL, DEFAULT 10.00` | Toleransi deviasi tekanan untuk status `PERLU_PERHATIAN` (%) |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT 1` | Penanda aturan aktif saat ini |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT)` | Admin terakhir yang mengubah standar |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Audit waktu perubahan |

#### 4. Tabel `sidewall_rules`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID aturan dinding ban |
| `condition_code` | `VARCHAR(30)` | `UNIQUE, NOT NULL` | Kode: `normal`, `retak`, `aus_tidak_merata`, `benjol`, `sobek` |
| `label` | `VARCHAR(80)` | `NOT NULL` | Label tampilan bahasa Indonesia |
| `resulting_status` | `ENUM('LAYAK','PERLU_PERHATIAN','TIDAK_LAYAK')` | `NOT NULL` | Dampak status otomatis |
| `description` | `TEXT` | `NULLABLE` | Penjelasan teknis kriteria fisik |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan & pembaruan |

#### 5. Tabel `inspections`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID sesi pengujian |
| `inspection_code` | `VARCHAR(32)` | `UNIQUE, NOT NULL` | Nomor dokumen uji (`PKB-YYYYMMDD-XXXX`) |
| `vehicle_id` | `BIGINT UNSIGNED` | `FK -> vehicles.id (RESTRICT)` | Kendaraan yang diuji |
| `inspector_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT)` | Petugas penguji pelaksana |
| `inspected_at` | `DATETIME` | `NOT NULL, INDEX` | Waktu pengesahan pengujian |
| `overall_status` | `ENUM('LAYAK','PERLU_PERHATIAN','TIDAK_LAYAK')` | `NOT NULL, INDEX` | Hasil akhir kelayakan kendaraan |
| `summary_notes` | `TEXT` | `NULLABLE` | Catatan umum hasil inspeksi |
| `standard_snapshot_json` | `JSON` | `NOT NULL` | Salinan parameter `tire_standards` & `sidewall_rules` saat uji |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamp sistem |

*Composite Indexes:* `INDEX idx_inspections_vehicle_date (vehicle_id, inspected_at)`, `INDEX idx_inspections_status_date (overall_status, inspected_at)`.

#### 6. Tabel `inspection_tire_items`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID detail ban |
| `inspection_id` | `BIGINT UNSIGNED` | `FK -> inspections.id (CASCADE)` | Referensi header pengujian |
| `tire_position` | `VARCHAR(20)` | `NOT NULL` | Kode posisi (`FL`, `FR`, `RL`, `RR`, `RL_IN`, `RL_OUT`, `RR_IN`, `RR_OUT`, `SPARE`) |
| `pressure_psi` | `DECIMAL(6,2)` | `NOT NULL` | Tekanan terukur dalam PSI |
| `pressure_kpa` | `DECIMAL(6,2)` | `NOT NULL` | Tekanan terukur/konversi dalam kPa |
| `tread_depth_mm` | `DECIMAL(4,2)` | `NOT NULL` | Kedalaman alur tapak terukur (mm) |
| `sidewall_condition` | `VARCHAR(30)` | `NOT NULL` | Kode kondisi fisik dinding ban |
| `item_status` | `ENUM('LAYAK','PERLU_PERHATIAN','TIDAK_LAYAK')` | `NOT NULL` | Status kelayakan individu ban |
| `evaluation_notes` | `VARCHAR(255)` | `NULLABLE` | Alasan teknis otomatis + catatan petugas |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULLABLE` | Timestamp sistem |

*Unique Constraint:* `UNIQUE uq_inspection_tire_pos (inspection_id, tire_position)`.

#### 7. Tabel `audit_logs`
| Kolom | Tipe Data MySQL | Constraint / Index | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID log audit |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id (RESTRICT)` | Pelaku perubahan |
| `action` | `VARCHAR(60)` | `NOT NULL, INDEX` | Jenis aksi (`UPDATE_STANDARD`, `DEACTIVATE_USER`, dll.) |
| `target_type` | `VARCHAR(80)` | `NOT NULL` | Nama model target |
| `target_id` | `BIGINT UNSIGNED` | `NOT NULL` | ID entitas target |
| `old_values` | `JSON` | `NULLABLE` | Nilai sebelum diubah |
| `new_values` | `JSON` | `NULLABLE` | Nilai sesudah diubah |
| `created_at` | `TIMESTAMP` | `NOT NULL` | Waktu kejadian |

---

## 3. Aturan Logika Penentuan Status Kelayakan Ban

### 3.1 Matriks Evaluasi Tiga Parameter (`TireEvaluationService`)

Setiap ban dievaluasi secara independen terhadap 3 dimensi berikut:

| Parameter | Kondisi `LAYAK` (Skor 1) | Kondisi `PERLU_PERHATIAN` (Skor 2) | Kondisi `TIDAK_LAYAK` (Skor 3) |
| :--- | :--- | :--- | :--- |
| **Kedalaman Tapak (`tread_depth_mm`)** | `depth >= warning_tread_depth_mm` (misal `>= 1.60 mm`) | `min_tread_depth_mm <= depth < warning_tread_depth_mm` (misal `1.00 – 1.59 mm`) | `depth < min_tread_depth_mm` (misal `< 1.00 mm`) |
| **Tekanan Angin (`pressure_psi`)** | `min_psi <= psi <= max_psi` | Dalam zona toleransi `%` di bawah `min_psi` atau di atas `max_psi` | Di luar batas bawah toleransi atau di atas batas atas toleransi |
| **Kondisi Dinding (`sidewall_condition`)** | `normal` (`LAYAK` di `sidewall_rules`) | `retak` halus / `aus_tidak_merata` (`PERLU_PERHATIAN` di `sidewall_rules`) | `benjol` / `sobek` hingga kawat (`TIDAK_LAYAK` di `sidewall_rules`) |

### 3.2 Aturan Agregasi Status
1. **Status Per Ban (`item_status`):**
   $$\text{item\_status} = \max(\text{skor\_tapak}, \text{skor\_tekanan}, \text{skor\_sidewall})$$
   - Skor `3` $\rightarrow$ `TIDAK_LAYAK`
   - Skor `2` $\rightarrow$ `PERLU_PERHATIAN`
   - Skor `1` $\rightarrow$ `LAYAK`
2. **Status Keseluruhan Kendaraan (`overall_status`):**
   $$\text{overall\_status} = \max_{i=1}^{n}(\text{item\_status}_i)$$
   Satu ban saja yang berstatus `TIDAK_LAYAK` otomatis menetapkan status akhir pengujian kendaraan menjadi `TIDAK_LAYAK` demi keselamatan operasional jalan raya.

---

## 4. Sistem Desain UI & Token Tailwind CSS

Antarmuka sistem mengadopsi **High-Contrast Telemetry & Financial Precision System** yang terinspirasi dari **Binance Design System** (`Binance-design-analysis`), disesuaikan untuk lingkungan operasional Pengujian Kendaraan Bermotor (PKB):

### 4.1 Filosofi Dual-Surface (Dark Command vs. Light Transactional)
- **Dark Command Surfaces (`#0b0e11` & `#1e2329`):** Digunakan pada halaman analitik, pemantauan, dan daftar master (`/login`, `/dashboard`, `/inspections`, `/vehicles`, `/tire-standards`, `/users`). Kanvas gelap mengurangi silau layar di ruang kontrol pengujian sekaligus membuat angka telemetri teknis dan tombol aksi utama **Yellow (`#FCD535`)** menonjol secara instan.
- **Light Transactional & Print Surfaces (`#ffffff` & `#fafafa`):** Digunakan pada layar input operasional lapangan (`/inspections/create`), formulir tambah/ubah master (`/vehicles/create`, `/vehicles/{id}/edit`), dan tampilan laporan cetak/PDF (`/inspections/{id}/report`). Latar terang memberikan kontras maksimal di area jalur uji yang terang serta kesiapan langsung untuk pencetakan kertas A4 tanpa pemborosan tinta.
- **Footer Terang Kontras (`#fafafa`):** Bagian footer pada seluruh halaman (termasuk halaman berkanvas gelap) menggunakan permukaan `#fafafa` dengan teks `#181a20` sebagai penutup visual halaman yang bersih.

### 4.2 Palet Warna & Peran Semantik PKB

| Token | Hex | Peran dalam Sistem PKB |
| :--- | :--- | :--- |
| `primary` | `#FCD535` | **Aksen Utama Tunggal:** Tombol CTA primer (*Simpan Pengujian*, *Mulai Inspeksi*, *Masuk*), indikator tab aktif, dan sorotan angka KPI utama. |
| `primary-active` | `#F0B90B` | State *hover* / *pressed* pada tombol CTA utama, serta aksen peringatan sedang (`PERLU_PERHATIAN`) pada mode terang. |
| `primary-disabled` | `#3A3A1F` | State tombol utama nonaktif di atas kanvas gelap. |
| `canvas-dark` | `#0B0E11` | Latar dasar utama halaman monitoring & daftar data. |
| `surface-card-dark` | `#1E2329` | Permukaan kartu KPI, tabel data, sidebar, dan panel filter pada mode gelap. |
| `surface-elevated-dark` | `#2B3139` | Elemen bersarang, baris *hover*, dan garis pembatas 1px (*hairline*) pada mode gelap. |
| `canvas-light` | `#FFFFFF` | Latar dasar halaman form inspeksi lapangan (`/inspections/create`) dan kertas laporan (`/inspections/{id}/report`). |
| `surface-soft-light` | `#FAFAFA` | Permukaan footer global dan kartu ringkasan lembut pada mode terang. |
| `hairline-on-light` | `#EAECEF` | Garis pembatas 1px (*hairline*) tabel, input form, dan sekat laporan pada mode terang. |
| `ink` / `body-on-light` | `#181A20` | Teks utama di atas permukaan terang dan teks hitam kontras tinggi di atas tombol kuning (`on-primary`). |
| `body` | `#EAECEF` | Teks utama di atas kanvas gelap (`#0B0E11`). |
| `muted` | `#707A8A` | Header kolom tabel, label metadata, caption, dan breadcrumb. |
| `trading-up` | `#0ECB81` | **Sinyal Semantik `LAYAK`:** Teks indikator parameter normal dan badge status lulus uji. |
| `trading-down` | `#F6465D` | **Sinyal Semantik `TIDAK_LAYAK`:** Teks indikator bahaya (tapak gundul, ban benjol/sobek, tekanan ekstrem) dan badge gagal uji. |
| `info` | `#3B82F6` | Cincin fokus keyboard (`focus:ring-2`) pada elemen input dan tombol. |

### 4.3 Tipografi & Angka Tabular
- **Editorial & UI Font (`font-sans`):** `Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif` (substitusi open-source presisi untuk *BinanceNova*) — digunakan untuk judul halaman, label form, navigasi, dan deskripsi.
- **Numerical & Technical Telemetry Font (`font-mono-num`):** `"JetBrains Mono", "IBM Plex Sans", monospace` dengan `font-variant-numeric: tabular-nums` (substitusi untuk *BinancePlex*) — **wajib digunakan** untuk seluruh nilai tekanan angin (`35.50 PSI`), kedalaman tapak (`4.25 mm`), kode pengujian (`PKB-20261126-0001`), nomor uji KIR, dan kartu penghitung statistik dashboard.

### 4.4 Elevasi, Radius & Aturan Visual
- **Flat Color Blocks & Hairlines:** Tidak menggunakan *drop-shadow* berat maupun *glassmorphism*. Pemisahan hierarki dicapai melalui lompatan kontras blok warna (`#0B0E11` ke `#1E2329`) dan garis tipis `1px solid` (`#2B3139` pada gelap, `#EAECEF` pada terang).
- **Border Radius:**
  - `4px` (`rounded`): Badge status (`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`) dan tombol aksi baris tabel.
  - `6px` (`rounded-md`): Tombol aksi standar (`height: 40px`, `padding: 12px 24px`) dan input form.
  - `8px` (`rounded-lg`): Input pencarian, kartu ringkasan parameter ban, dan kartu langkah transaksi.
  - `12px` (`rounded-xl`): Kontainer tabel utama, panel grafik dashboard, dan kartu login.
  - `9999px` (`rounded-full`): Tombol aksi sorotan utama (*Mulai Pengujian Baru* di header dashboard).

### 4.5 Konfigurasi `tailwind.config.js`

```javascript
/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          DEFAULT: '#FCD535',
          active: '#F0B90B',
          disabled: '#3A3A1F',
        },
        canvas: {
          dark: '#0B0E11',
          light: '#FFFFFF',
        },
        surface: {
          'card-dark': '#1E2329',
          'elevated-dark': '#2B3139',
          'soft-light': '#FAFAFA',
          'strong-light': '#F5F5F5',
        },
        hairline: {
          dark: '#2B3139',
          light: '#EAECEF',
          strong: '#CDD1D6',
        },
        ink: {
          DEFAULT: '#181A20',
          dark: '#EAECEF',
          muted: '#707A8A',
          'muted-strong': '#929AA5',
        },
        status: {
          layak: '#0ECB81',
          perhatian: '#F0B90B',
          tidak: '#F6465D',
          info: '#3B82F6',
        },
      },
      fontFamily: {
        sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
        mono: ['JetBrains Mono', 'IBM Plex Sans', 'monospace'],
      },
      borderRadius: {
        xs: '2px',
        sm: '4px',
        md: '6px',
        lg: '8px',
        xl: '12px',
      },
    },
  },
  plugins: [],
};
```

---

## 5. Rancangan Tata Letak & Wireframe 8 Halaman Utama

### 5.1 Halaman Login (`/login`) — Dark Canvas (`#0B0E11`)
- **Struktur:** Latar `#0B0E11` penuh, kartu terpusat (`max-w-[420px]`, latar `#1E2329`, border `1px solid #2B3139`, `rounded-xl`, padding `32px`).
- **Elemen:**
  - Logo/Wordmark unit PKB dengan aksen kuning `#FCD535` + subjudul *"Sistem Digitalisasi Pemeriksaan Kondisi Ban"*.
  - Input `Email atau Username` dan `Password` (dengan tombol ikon mata *toggle show/hide password*).
  - Checkbox `Ingat sesi saya` (*Remember Me*).
  - Tombol penuh `Masuk ke Sistem` (`bg-[#FCD535] text-[#181A20] font-semibold h-10 rounded-md`).
  - Pesan error validasi berwarna `#F6465D` di atas form jika kredensial salah atau akun dinonaktifkan.

### 5.2 Halaman Dashboard (`/dashboard`) — Dark Telemetry Command Center (`#0B0E11`)
- **Top Nav (`64px`, `#0B0E11`, border-b `#2B3139`):** Navigasi horizontal (`Dashboard`, `Pemeriksaan Baru`, `Riwayat Uji`, `Master Kendaraan`, plus `Standar Ban` & `Pengguna` khusus Admin), info role pengguna, dan tombol `Keluar`.
- **Hero Action Strip:** Judul halaman (`24px` semibold) + tombol CTA pill kuning `+ Input Pemeriksaan Baru` (`bg-[#FCD535] text-[#181A20] rounded-full px-8 py-3.5`).
- **4 Kartu KPI Angka Tabular (`font-mono`, `32px` bold):**
  1. `Total Pengujian Bulan Ini` (angka putih `#FFFFFF`)
  2. `Kendaraan Layak` (angka hijau `#0ECB81` + persentase)
  3. `Perlu Perhatian` (angka kuning `#FCD535` + jumlah unit)
  4. `Tidak Layak Jalan` (angka merah `#F6465D` + jumlah unit)
- **Grid Utama (8/4 Split):**
  - **Kolom Kiri (8 Kolom — `markets-table-card`):** Tabel *Pengujian Terbaru Hari Ini* (Kolom: Kode Uji, No. Uji / No. Pol, Kategori, Status Akhir, Waktu, Aksi `Laporan ->`).
  - **Kolom Kanan (4 Kolom):** Ringkasan Rasio Kelayakan per Kategori Kendaraan & Pintasan Cepat Pencarian Nomor Uji KIR.

### 5.3 Halaman Data Master Kendaraan (`/vehicles`)
- **Mode Daftar (`/vehicles` — Dark Surface `#0B0E11`):**
  - Bar pencarian real-time (`No. Uji KIR / No. Polisi / No. Rangka`) + filter `Kategori Kendaraan` + tombol kuning `+ Tambah Kendaraan`.
  - Tabel data (`#1E2329`, `rounded-xl`) dengan kolom monospace untuk `No. Uji KIR`, `No. Polisi`, dan `No. Rangka`, konfigurasi roda (`2 Sumbu / 4 Roda`), serta tombol aksi `Ubah`, `Riwayat`, dan `Hapus (Soft Delete)`.
- **Mode Form Tambah/Edit (`/vehicles/create` & `/vehicles/{id}/edit` — Light Transactional `#FFFFFF`):**
  - Kartu putih bersih (`border #EAECEF`, `rounded-lg`, padding `24px`) dengan pilihan preset konfigurasi sumbu & jumlah ban otomatis agar petugas tidak salah menentukan posisi roda.

### 5.4 Halaman Standar Kelayakan Ban (`/tire-standards`) — Khusus Admin/Supervisor
- **Tata Letak:** Kanvas gelap `#0B0E11` dengan 4 tab kategori kendaraan (`Mobil Penumpang`, `Bus`, `Mobil Barang`, `Kereta Gandengan`).
- **Kartu Konfigurasi Ambang Batas (`#1E2329`, `rounded-xl`, padding `24px`):**
  - Input numerik tabular untuk `Kedalaman Tapak Minimum Mutlak (mm)`, `Ambang Peringatan Dini Tapak (mm)`, `Tekanan Angin Minimum (PSI)`, `Tekanan Angin Maksimum (PSI)`, dan `Toleransi Deviasi Tekanan (%)`.
  - Tabel **Aturan Kondisi Sidewall (`sidewall_rules`)** yang menampilkan pemetaan langsung kode fisik (`normal`, `retak`, `aus_tidak_merata`, `benjol`, `sobek`) ke status kelayakan hasil (`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`).
  - Tombol simpan `Perbarui Standar Kelayakan` (`#FCD535`) yang otomatis mencatat perubahan ke `audit_logs`.

### 5.5 Halaman Input & Proses Pemeriksaan Ban (`/inspections/create`) — Light Transactional Surface (`#FFFFFF`)
Halaman ini sengaja menggunakan **Light Transactional Surface (`#FFFFFF`)** agar petugas di jalur uji kendaraan memiliki visibilitas maksimal dan bebas silau saat memasukkan data lapangan:
- **Bagian 1 — Identitas Kendaraan (Kartu `#FFFFFF`, border `#EAECEF`):**
  - Dropdown pencarian cepat kendaraan berdasarkan `No. Uji KIR` atau `No. Polisi`.
  - Setelah dipilih, tampil ringkasan identitas kendaraan (Kategori, Merek/Tahun, Konfigurasi Roda) dan standar ambang batas aktif yang berlaku sebagai panduan penguji.
- **Bagian 2 — Panel Input Pengukuran Fisik Per Roda (Dinamis sesuai jumlah roda):**
  - Setiap posisi roda (`FL`, `FR`, `RL`, `RR`, dst.) dirender sebagai sub-kartu terstruktur (`border #EAECEF`, `rounded-lg`, padding `16px`) berisi:
    1. **Tekanan Angin:** Input angka tabular (`font-mono text-lg`) + pemilih satuan `PSI` / `kPa` dengan konversi otomatis real-time di sebelahnya.
    2. **Kedalaman Tapak (`mm`):** Input angka tabular `0.00` mm.
    3. **Kondisi Sidewall:** Radio button / select visual (`Normal`, `Retak Halus`, `Aus Tidak Merata`, `Benjol`, `Sobek`).
    4. **Catatan Visual Ban:** Input teks singkat opsional.
    5. **Indikator Pratinjau Langsung (Alpine.js):** Menampilkan lencana estimasi real-time (`LAYAK` hijau `#0ECB81`, `PERLU PERHATIAN` kuning `#F0B90B`, atau `TIDAK LAYAK` merah `#F6465D`) saat angka diketik.
- **Bagian 3 — Catatan Umum & Tombol Eksekusi:**
  - Textarea `Catatan Pemeriksaan Umum` + tombol utama `Validasi & Simpan Hasil Pengujian` (`bg-[#FCD535] text-[#181A20] font-semibold px-6 py-3 rounded-md`).

### 5.6 Halaman Riwayat Pengujian (`/inspections`) — Dark Surface (`#0B0E11`)
- **Filter Bar (`#1E2329`, `rounded-lg`, padding `16px`):** Pencarian `Kode Uji / No. Pol / No. Uji`, rentang tanggal (`Dari Tanggal` – `Sampai Tanggal`), filter `Status Kelayakan`, dan filter `Petugas Penguji`.
- **Tabel Histori Pengujian:** Menampilkan seluruh catatan pengujian dengan badge status semantik (`#0ECB81`, `#FCD535`, `#F6465D`), jumlah ban bermasalah (misal `4/4 Layak` atau `1 Ban Tidak Layak`), nama petugas, dan tombol langsung `Detail & Cetak Laporan`.

### 5.7 Halaman Detail & Cetak Laporan Digital (`/inspections/{id}/report`)
- **Action Toolbar (Kelas `.no-print`, tidak ikut tercetak):** Tombol `<- Kembali ke Riwayat`, tombol utama kuning `Cetak Laporan (Print)` (`window.print()`), dan tombol sekunder `Unduh PDF Resmi`.
- **Lembar Laporan Resmi A4 (`#FFFFFF`, teks `#181A20`, border `#EAECEF`):** Tampilan pratinjau yang 100% identik dengan hasil cetak kertas A4 (detail struktur dijelaskan pada Bagian 6).

### 5.8 Halaman Manajemen Pengguna (`/users`) — Khusus Admin/Supervisor
- **Tata Letak:** Kanvas gelap `#0B0E11`, tombol kuning `+ Tambah Akun Petugas`, dan tabel pengguna (`Nama`, `NIP/NRP`, `Username/Email`, `Peran [Admin / Petugas]`, `Status [Aktif / Nonaktif]`, `Aksi [Edit / Toggle Aktif]`).

---

## 6. Spesifikasi Tata Letak Cetak & PDF Resmi PKB

Template cetak (`resources/views/layouts/print.blade.php` & `resources/views/reports/pdf.blade.php`) dirancang dengan ukuran standar **ISO A4 Portrait (`210mm × 297mm`)**, margin `15mm`, latar mutlak putih `#FFFFFF`, dan teks tinta hitam `#181A20` agar tajam dan hemat tinta:

### 6.1 Struktur Anatomi Laporan A4
1. **Kop Instansi Resmi:** Logo Pemerintah Daerah / Dinas Perhubungan — Unit Pelaksana Teknis Pengujian Kendaraan Bermotor (UPT PKB), alamat unit uji, dan garis pemisah ganda (`2px solid #181A20`).
2. **Judul Dokumen & Kode Uji:**
   - Judul: `LAPORAN HASIL PEMERIKSAAN FISIK KONDISI BAN KENDARAAN BERMOTOR`
   - Nomor Dokumen (`font-mono`): `PKB-20261126-0001` | Tanggal & Waktu Uji.
3. **Blok Informasi Kendaraan (Grid 2 Kolom dengan Border `1px solid #EAECEF`):**
   - Kolom Kiri: Nomor Uji (KIR), Nomor Polisi (TNKB), Nomor Rangka.
   - Kolom Kanan: Kategori Kendaraan, Merek / Tipe / Tahun, Konfigurasi Sumbu & Roda.
4. **Kotak Keputusan Status Kelayakan Akhir:**
   - Kotak penegasan status akhir kendaraan (`LAYAK`, `PERLU PERHATIAN`, atau `TIDAK LAYAK`) beserta ringkasan ambang batas standar teknis yang digunakan pada saat pengujian (`Snapshot Standar`).
5. **Tabel Rincian Hasil Pemeriksaan Per Roda:**
   - Kolom: `No` | `Posisi Ban` | `Tekanan (PSI / kPa)` | `Kedalaman Tapak (mm)` | `Kondisi Sidewall` | `Status Ban` | `Keterangan Evaluasi`.
   - Seluruh kolom angka menggunakan font monospace tabular rata kanan agar mudah dibandingkan antar roda kiri dan kanan.
6. **Catatan Umum & Blok Pengesahan Tanda Tangan:**
   - Kotak `Catatan Pemeriksaan Petugas`.
   - Area tanda tangan 2 kolom di bagian bawah halaman:
     - Kiri: Mengetahui, Kepala Unit / Supervisor PKB.
     - Kanan: Petugas Penguji Kendaraan Bermotor (Nama Lengkap & NIP/NRP tercetak otomatis).

### 6.2 Aturan CSS `@media print` (`resources/css/print.css`)

```css
@media print {
  @page {
    size: A4 portrait;
    margin: 14mm 15mm;
  }

  body {
    background-color: #ffffff !important;
    color: #181a20 !important;
    font-size: 10pt;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .no-print,
  nav,
  aside,
  footer.app-footer {
    display: none !important;
  }

  .print-sheet {
    width: 100% !important;
    max-width: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    box-shadow: none !important;
  }

  table.tire-report-table {
    width: 100%;
    border-collapse: collapse;
  }

  table.tire-report-table thead {
    display: table-header-group;
  }

  table.tire-report-table tr {
    break-inside: avoid;
    page-break-inside: avoid;
  }

  .signature-block {
    break-inside: avoid;
    page-break-inside: avoid;
  }
}
```