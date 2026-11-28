# CONTRACT.md — Kontrak Teknis, Aturan Validasi, Matriks RBAC & Acceptance Criteria Sistem PKB

Dokumen ini merupakan **perjanjian spesifikasi teknis dan fungsional yang mengikat** (*binding contract*) antara lapisan antarmuka (Blade/Alpine/Tailwind), lapisan aplikasi (Laravel Controllers/Requests/Services), dan lapisan basis data (MySQL 8.0) pada sistem **Digitalisasi Pemeriksaan Kondisi Ban pada Pengujian Kendaraan Bermotor (PKB)**.

Setiap implementasi kode maupun pengujian otomatis (`php artisan test`) wajib tunduk pada aturan dalam kontrak ini.

---

## 1. Kontrak Enum & Nilai Domain Baku

Seluruh komponen sistem wajib menggunakan nilai string baku (*backed enum values*) berikut tanpa variasi huruf kapital atau sinonim:

| Domain | Nama Enum PHP | Nilai Baku di MySQL & Payload | Keterangan |
| :--- | :--- | :--- | :--- |
| **Peran Pengguna** | `App\Enums\Role` | `admin`, `petugas` | `admin` = Supervisor/Admin PKB; `petugas` = Petugas Penguji |
| **Status Kelayakan** | `App\Enums\EligibilityStatus` | `LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK` | Berlaku untuk `item_status` per ban dan `overall_status` kendaraan |
| **Kategori Kendaraan** | `App\Enums\VehicleCategory` | `mobil_penumpang`, `bus`, `mobil_barang`, `kereta_gandengan` | Menentukan referensi baris `tire_standards` aktif |
| **Kondisi Sidewall** | `App\Enums\SidewallCondition` | `normal`, `retak`, `aus_tidak_merata`, `benjol`, `sobek` | Menentukan pemetaan ke `sidewall_rules` |
| **Posisi Roda/Ban** | `App\Enums\TirePosition` | `FL`, `FR`, `RL`, `RR`, `RL_IN`, `RL_OUT`, `RR_IN`, `RR_OUT`, `SPARE` | Kode posisi unik per sesi pengujian |

---

## 2. Kontrak Validasi Input & Output

### 2.1 Autentikasi (`/login`)
- **Input Wajib:**
  - `login`: `required|string|max:120` (mencocokkan kolom `email` atau `username`).
  - `password`: `required|string|min:8|max:100`.
  - `remember`: `nullable|boolean`.
- **Aturan Bisnis:**
  - Kredensial diverifikasi terhadap hash Bcrypt pada tabel `users`.
  - Jika kredensial valid tetapi `is_active === false` atau `deleted_at !== null`, sistem **wajib menolak login** dan mengembalikan pesan error: `"Akun Anda telah dinonaktifkan oleh Supervisor PKB."`
  - Rate limiting: Maksimal **5 kali** percobaan gagal per menit per kombinasi IP + `login`, setelah itu mengembalikan HTTP `429 Too Many Requests`.

### 2.2 Master Kendaraan (`/vehicles`)
- **Input Wajib (`StoreVehicleRequest` & `UpdateVehicleRequest`):**
  - `test_number`: `required|string|max:40|unique:vehicles,test_number` (diabaikan untuk ID sendiri saat update; otomatis dinormalisasi ke `UPPERCASE` & `TRIM`).
  - `plate_number`: `required|string|max:20|unique:vehicles,plate_number` (otomatis `UPPERCASE` & spasi tunggal).
  - `chassis_number`: `required|string|max:50|unique:vehicles,chassis_number` (otomatis `UPPERCASE`).
  - `vehicle_category`: `required|in:mobil_penumpang,bus,mobil_barang,kereta_gandengan`.
  - `brand`: `required|string|max:60`.
  - `model`: `required|string|max:80`.
  - `manufacture_year`: `required|integer|min:1970|max:{current_year + 1}`.
  - `axle_count`: `required|integer|min:2|max:6`.
  - `tire_count`: `required|integer|min:4|max:18`.
- **Aturan Penghapusan:**
  - Penghapusan hanya menggunakan *soft delete* (`deleted_at`). Jika kendaraan sudah memiliki minimal 1 rekaman di `inspections`, penghapusan wajib ditolak dengan pesan informatif agar integritas riwayat uji terjaga.

### 2.3 Standar Kelayakan Ban (`/tire-standards` — Khusus `admin`)
- **Input Wajib (`UpdateTireStandardRequest`):**
  - `vehicle_category`: `required|in:mobil_penumpang,bus,mobil_barang,kereta_gandengan`.
  - `min_tread_depth_mm`: `required|numeric|min:0.50|max:10.00`.
  - `warning_tread_depth_mm`: `required|numeric|gt:min_tread_depth_mm|max:15.00`.
  - `min_pressure_psi`: `required|numeric|min:15.00|max:150.00`.
  - `max_pressure_psi`: `required|numeric|gt:min_pressure_psi|max:180.00`.
  - `pressure_tolerance_percent`: `required|numeric|min:0.00|max:30.00`.
  - `sidewall_rules`: `required|array|min:5` (memetakan setiap `condition_code` ke `LAYAK`, `PERLU_PERHATIAN`, atau `TIDAK_LAYAK`).
- **Output & Efek Samping:**
  - Memperbarui rekaman aktif di `tire_standards` dan `sidewall_rules` dalam transaksi atomik serta menyisipkan 1 baris rekaman audit (`action = 'UPDATE_STANDARD'`) di `audit_logs`.

### 2.4 Form Input & Proses Pengujian Ban (`/inspections/create` -> `POST /inspections`)
- **Input Payload Kontrak:**
  - `vehicle_id`: `required|integer|exists:vehicles,id,deleted_at,NULL`.
  - `pressure_unit`: `required|in:PSI,kPa`.
  - `summary_notes`: `nullable|string|max:1000`.
  - `tires`: `required|array|min:4|max:18`.
  - `tires.*.tire_position`: `required|distinct|in:FL,FR,RL,RR,RL_IN,RL_OUT,RR_IN,RR_OUT,SPARE`.
  - `tires.*.pressure_value`: `required|numeric|min:0|max:1380` (jika `PSI`, batas atas `200.00`; jika `kPa`, batas atas `1380.00`).
  - `tires.*.tread_depth_mm`: `required|numeric|min:0.00|max:30.00`.
  - `tires.*.sidewall_condition`: `required|in:normal,retak,aus_tidak_merata,benjol,sobek`.
  - `tires.*.notes`: `nullable|string|max:200`.
- **Konversi Satuan Wajib (`UnitConverter`):**
  - Jika `pressure_unit === 'PSI'`:
    - `pressure_psi = round($pressure_value, 2)` - `pressure_kpa = round($pressure_value * 6.89476, 2)`
  - Jika `pressure_unit === 'kPa'`:
    - `pressure_kpa = round($pressure_value, 2)` - `pressure_psi = round($pressure_value * 0.145038, 2)`
- **Output Persistensi:**
  - Menghasilkan `inspection_code` unik dengan format `PKB-YYYYMMDD-XXXX` (nomor urut harian 4 digit dengan *zero-padding*).
  - Menyimpan salinan standar aktif ke `standard_snapshot_json`.
  - Mengarahkan pengguna (`302 Redirect`) ke `/inspections/{id}/report` dengan flash message sukses.

### 2.5 Manajemen Pengguna (`/users` — Khusus `admin`)
- **Input Wajib:**
  - `name`: `required|string|max:120`.
  - `username`: `required|string|alpha_dash|min:4|max:50|unique:users,username`.
  - `email`: `required|email|max:120|unique:users,email`.
  - `nip_nrp`: `nullable|string|max:30`.
  - `role`: `required|in:admin,petugas`.
  - `password`: `required|string|min:8|confirmed` (opsional/nullable saat edit jika tidak diubah).
  - `is_active`: `required|boolean`.
- **Proteksi Keamanan Akun:**
  - Admin tidak diizinkan mengubah `role` miliknya sendiri menjadi `petugas` atau mengubah `is_active` miliknya sendiri menjadi `false` (mencegah kondisi sistem tanpa admin aktif).

---

## 3. Kontrak Logika Status Kelayakan Ban (`TireEvaluationService`)

Evaluasi bersifat deterministik dan dijalankan sepenuhnya di server. Misalkan parameter standar aktif untuk kategori kendaraan adalah:
- $T_{\min}$ = `min_tread_depth_mm`
- $T_{\text{warn}}$ = `warning_tread_depth_mm`
- $P_{\min}$ = `min_pressure_psi`
- $P_{\max}$ = `max_pressure_psi`
- $\text{Tol}$ = `pressure_tolerance_percent / 100`
- $P_{\text{low\_tol}} = \text{round}(P_{\min} \times (1 - \text{Tol}), 2)$
- $P_{\text{high\_tol}} = \text{round}(P_{\max} \times (1 + \text{Tol}), 2)$

### 3.1 Rumus Sub-Status Per Parameter
1. **Sub-Status Kedalaman Tapak ($S_{\text{tread}}$) untuk nilai ukur $d$ (`tread_depth_mm`):**
   - Jika $d < T_{\min}$ $\rightarrow$ `TIDAK_LAYAK` (Alasan: `"Kedalaman tapak (${d} mm) di bawah batas minimum (${T_min} mm)"`)
   - Jika $T_{\min} \le d < T_{\text{warn}}$ $\rightarrow$ `PERLU_PERHATIAN` (Alasan: `"Kedalaman tapak (${d} mm) mendekati batas keausan (${T_warn} mm)"`)
   - Jika $d \ge T_{\text{warn}}$ $\rightarrow$ `LAYAK`
2. **Sub-Status Tekanan Angin ($S_{\text{press}}$) untuk nilai ukur $p$ (`pressure_psi`):**
   - Jika $p < P_{\text{low\_tol}}$ $\rightarrow$ `TIDAK_LAYAK` (Alasan: `"Tekanan angin (${p} PSI) sangat kurang dari batas toleransi (${P_low_tol} PSI)"`)
   - Jika $p > P_{\text{high\_tol}}$ $\rightarrow$ `TIDAK_LAYAK` (Alasan: `"Tekanan angin (${p} PSI) melebihi batas maksimum toleransi (${P_high_tol} PSI)"`)
   - Jika $P_{\text{low\_tol}} \le p < P_{\min}$ $\rightarrow$ `PERLU_PERHATIAN` (Alasan: `"Tekanan angin (${p} PSI) sedikit di bawah standar (${P_min} PSI)"`)
   - Jika $P_{\max} < p \le P_{\text{high\_tol}}$ $\rightarrow$ `PERLU_PERHATIAN` (Alasan: `"Tekanan angin (${p} PSI) sedikit di atas standar (${P_max} PSI)"`)
   - Jika $P_{\min} \le p \le P_{\max}$ $\rightarrow$ `LAYAK`
3. **Sub-Status Dinding Samping ($S_{\text{sidewall}}$):**
   - Diambil langsung dari kolom `resulting_status` pada tabel `sidewall_rules` sesuai `sidewall_condition` yang dipilih.

### 3.2 Bobot Dominasi & Agregasi Akhir
- Pemetaan bobot: `LAYAK = 1`, `PERLU_PERHATIAN = 2`, `TIDAK_LAYAK = 3`.
- **Status Ban Individu (`item_status`):** Bobot tertinggi dari $\{S_{\text{tread}}, S_{\text{press}}, S_{\text{sidewall}}\}$.
- **Status Akhir Kendaraan (`overall_status`):** Bobot tertinggi dari seluruh `item_status` pada sesi pengujian tersebut.
- **Pengecualian Ban Cadangan (`SPARE`):** Jika ban cadangan (`SPARE`) ikut diperiksa, statusnya tetap dievaluasi dan ditampilkan di laporan; apabila ban cadangan `TIDAK_LAYAK`, status kendaraan tidak boleh otomatis `LAYAK` (minimal `PERLU_PERHATIAN` atau mengikuti aturan `sidewall_rules` sesuai kebijakan supervisor). Secara default, seluruh item dalam `inspection_tire_items` ikut serta dalam agregasi *worst-case*.

---

## 4. Kontrak Hak Akses & Matriks RBAC

Sistem menerapkan pemisahan hak akses ketat antara peran **`petugas`** dan **`admin`**. Permintaan tanpa sesi valid diarahkan ke `/login` (`302`). Permintaan dengan sesi valid tetapi melanggar hak akses peran wajib mengembalikan **`403 Forbidden`**.

| Modul / Endpoint | Metode HTTP | Rute URL | Tamu (`Guest`) | Petugas (`petugas`) | Admin/Supervisor (`admin`) |
| :--- | :--- | :--- | :---: | :---: | :---: |
| **Form Login** | `GET / POST` | `/login` | Diizinkan | Redirect `/dashboard` | Redirect `/dashboard` |
| **Logout** | `POST` | `/logout` | Redirect `/login` | Diizinkan | Diizinkan |
| **Dashboard Statistik** | `GET` | `/dashboard` | `302 -> /login` | Diizinkan (`200`) | Diizinkan (`200`) |
| **Lihat Master Kendaraan** | `GET` | `/vehicles` | `302 -> /login` | Diizinkan (`200`) | Diizinkan (`200`) |
| **Tambah & Edit Kendaraan** | `GET / POST / PUT` | `/vehicles/create`, `/vehicles/{id}/edit` | `302 -> /login` | Diizinkan (`200/302`) | Diizinkan (`200/302`) |
| **Hapus Master Kendaraan** | `DELETE` | `/vehicles/{id}` | `302 -> /login` | **`403 Forbidden`** | Diizinkan (Soft Delete) |
| **Standar Kelayakan Ban** | `GET / PUT` | `/tire-standards` | `302 -> /login` | **`403 Forbidden`** | Diizinkan (`200/302`) |
| **Input & Simpan Inspeksi** | `GET / POST` | `/inspections/create`, `/inspections` | `302 -> /login` | Diizinkan (`200/302`) | Diizinkan (`200/302`) |
| **Riwayat & Detail Inspeksi** | `GET` | `/inspections`, `/inspections/{id}` | `302 -> /login` | Diizinkan (`200`) | Diizinkan (`200`) |
| **Laporan Cetak & Unduh PDF** | `GET` | `/inspections/{id}/report`, `/inspections/{id}/report/pdf` | `302 -> /login` | Diizinkan (`200`) | Diizinkan (`200`) |
| **Manajemen Pengguna** | `GET / POST / PUT / PATCH` | `/users`, `/users/*` | `302 -> /login` | **`403 Forbidden`** | Diizinkan (`200/302`) |

---

## 5. Kontrak Struktur Data Laporan Digital & PDF

Setiap dokumen laporan resmi (`/inspections/{id}/report` dan unduhan PDF) wajib memuat elemen data berikut secara lengkap dan tidak boleh kosong (*null-safe*):

1. **Metadata Dokumen:**
   - Kode Inspeksi (`inspection_code`, format `PKB-YYYYMMDD-XXXX`).
   - Waktu Pengujian (`inspected_at`, format `d M Y, H:i WIB`).
2. **Identitas Kendaraan:**
   - Nomor Uji KIR (`test_number`), Nomor Polisi (`plate_number`), Nomor Rangka (`chassis_number`), Kategori Kendaraan (label Bahasa Indonesia), Merek & Model, Tahun Pembuatan, Konfigurasi Sumbu/Roda.
3. **Referensi Standar Historis (`standard_snapshot_json`):**
   - Ambang batas minimum tapak (`min_tread_depth_mm`), ambang peringatan tapak (`warning_tread_depth_mm`), serta rentang tekanan ideal (`min_pressure_psi` – `max_pressure_psi`) yang berlaku saat pengujian disahkan.
4. **Rincian Tabel Ban (`inspection_tire_items`):**
   - Diurutkan deterministik berdasarkan posisi roda (`FL`, `FR`, `RL`, `RR`, `RL_IN`, `RL_OUT`, `RR_IN`, `RR_OUT`, `SPARE`).
   - Memuat nilai `pressure_psi`, `pressure_kpa`, `tread_depth_mm`, label `sidewall_condition`, badge `item_status`, dan `evaluation_notes`.
5. **Keputusan Akhir & Pengesahan:**
   - Badge besar status akhir (`LAYAK` / `PERLU PERHATIAN` / `TIDAK LAYAK`), `summary_notes`, nama lengkap & `nip_nrp` petugas penguji, serta kolom pengesahan Supervisor PKB.

---

## 6. Standar Error Handling & Kode Respons HTTP

| Skenario Kesalahan | Kode HTTP | Perilaku Sistem Wajib |
| :--- | :---: | :--- |
| **Validasi Form Gagal** (input kosong, nilai negatif, posisi ban duplikat) | `422` / `302` | Mengembalikan pengguna ke form sebelumnya dengan `old()` input utuh dan pesan error spesifik per field dalam Bahasa Indonesia. |
| **Akses Tanpa Hak Peran** (misal petugas mengakses `/users`) | `403` | Menampilkan halaman error `403` bertema sistem dengan tombol kembali ke `/dashboard`. |
| **Entitas Tidak Ditemukan** (ID kendaraan atau ID laporan tidak valid) | `404` | Menampilkan halaman `404` yang ramah pengguna tanpa membocorkan *stack trace*. |
| **Standar Kelayakan Belum Tersedia** (`MissingTireStandardException`) | `422` / `302` | Melakukan *rollback* transaksi, tidak menyimpan data parsial, dan menampilkan banner peringatan agar Admin mengonfigurasi standar kategori kendaraan tersebut. |
| **Kegagalan Transaksi Database / Server** | `500` | Mencatat detail teknis ke `storage/logs/laravel.log`, melakukan *rollback* penuh pada `DB::transaction()`, dan menampilkan pesan error umum tanpa detail SQL. |

---

## 7. Kriteria Penerimaan (*Acceptance Criteria*) Per Fitur

Sistem dinyatakan siap rilis apabila seluruh kriteria penerimaan berikut terpenuhi 100%:

1. **AC-01 — Autentikasi & Sesi (`/login`):**
   - Pengguna dapat masuk menggunakan email maupun username dengan password yang benar.
   - Tombol *toggle* mata menampilkan/menyembunyikan karakter password.
   - Akun yang dinonaktifkan oleh admin langsung ditolak saat login maupun saat sesi sedang berjalan.
2. **AC-02 — Dashboard Real-Time (`/dashboard`):**
   - Menampilkan total pengujian, jumlah kendaraan `LAYAK`, `PERLU_PERHATIAN`, dan `TIDAK_LAYAK` yang 100% akurat sesuai data di tabel `inspections`.
   - Angka statistik dirender menggunakan font monospace tabular (`JetBrains Mono`) dengan kontras tinggi di atas kanvas gelap `#0B0E11`.
3. **AC-03 — Data Master Kendaraan (`/vehicles`):**
   - Petugas dan Admin dapat menambah kendaraan baru tanpa duplikasi nomor uji KIR, nomor polisi, maupun nomor rangka.
   - Pencarian kendaraan berdasarkan nomor uji atau nomor polisi mengembalikan hasil dalam waktu `< 300ms`.
4. **AC-04 — Standar Kelayakan Terkonfigurasi (`/tire-standards`):**
   - Perubahan ambang batas oleh Admin langsung memengaruhi hasil evaluasi pengujian berikutnya tanpa mengubah hasil laporan pengujian lama yang sudah tersimpan.
   - Setiap perubahan tercatat di `audit_logs`.
5. **AC-05 — Input & Proses Pemeriksaan Ban (`/inspections/create`):**
   - Jumlah kartu input ban muncul otomatis sesuai jumlah roda kendaraan yang dipilih.
   - Pratinjau status di browser cocok 100% dengan hasil kalkulasi akhir server (`TireEvaluationService`).
   - Penyimpanan bersifat atomik: 1 header inspeksi dan seluruh item ban tersimpan bersamaan di MySQL.
6. **AC-06 — Riwayat Pengujian (`/inspections`):**
   - Filter kombinasi (tanggal + status + kata kunci kendaraan) berfungsi akurat dengan paginasi yang mempertahankan parameter query string.
7. **AC-07 — Laporan Digital & Cetak PDF (`/inspections/{id}/report`):**
   - Mode cetak browser (`Ctrl+P`) menyembunyikan seluruh navigasi dan tombol aksi, serta menghasilkan tata letak kertas A4 yang rapi.
   - Tombol `Unduh PDF` menghasilkan file `.pdf` valid yang dapat dibuka di semua PDF reader standar.
8. **AC-08 — Manajemen Pengguna (`/users`):**
   - Hanya `admin` yang dapat mengakses halaman ini, membuat akun petugas baru, menetapkan peran, dan menonaktifkan akun petugas yang sudah tidak bertugas.