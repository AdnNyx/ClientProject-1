# Antigravity.md — Panduan Operasional Agent, Guardrails Anti-Regresi & Penanganan Edge Case

Dokumen ini mengatur disiplin operasional harian bagi AI coding agent saat mengeksekusi tugas, menjaga stabilitas kode lintas sesi (*anti-regression*), mengelola *state* data aplikasi, menangani kasus tepi (*edge cases*) pada domain Pengujian Kendaraan Bermotor (PKB), serta melakukan serah terima (*handoff*) antar sesi kerja.

---

## 1. Prinsip Operasional Agent

1. **Deterministic & Contract-Driven:** Setiap perubahan kode wajib merujuk pada skema di `AGENTS.md`, arsitektur di `DESIGN.md`, status di `PROGRESS.md`, dan aturan mengikat di `CONTRACT.md`. Agent dilarang berimprovisasi mengubah nama kolom, enum status, atau aturan bisnis tanpa memperbarui kontrak terlebih dahulu.
2. **Zero-Regression Discipline:** Tidak ada fitur baru yang dianggap selesai apabila merusak fitur lama atau menggagalkan rangkaian pengujian otomatis (`php artisan test`).
3. **Fail-Safe by Default:** Pada sistem PKB yang menyangkut keselamatan transportasi jalan, setiap ambiguitas data atau kegagalan validasi wajib gagal secara aman (*fail-closed*)—sistem tidak boleh meloloskan status `LAYAK` apabila salah satu parameter gagal dievaluasi.

---

## 2. Protokol Eksekusi Tugas (*Task Execution Lifecycle*)

Setiap kali menerima instruksi pengerjaan modul atau perbaikan bug, agent wajib menjalankan 4 tahapan berikut secara berurutan:

### Tahap 1: Pre-Flight Check (Sebelum Menulis Kode)
- Baca `PROGRESS.md` untuk mengetahui fase aktif dan dependensi modul yang sudah selesai.
- Periksa struktur migrasi terbaru di `database/migrations/` dan definisi Enum di `app/Enums/` agar tidak terjadi duplikasi atau inkonsistensi tipe data.
- Jalankan `php artisan test` untuk memastikan *baseline* repositori dalam kondisi hijau sebelum disentuh.

### Tahap 2: Isolasi & Implementasi Terarah
- Kerjakan satu cakupan tugas (*single concern*) per iterasi. Jangan mencampur refaktor kosmetik besar-besaran dengan perubahan logika validasi kelayakan ban.
- Gunakan *Dependency Injection* pada Controller dan Service (`TireEvaluationService`, `InspectionService`, `ReportPdfService`).
- Pastikan seluruh label antarmuka, pesan validasi form, dan keterangan laporan cetak menggunakan Bahasa Indonesia yang baku dan sesuai istilah teknis PKB.

### Tahap 3: Verifikasi Otomatis & Audit Manual
- Tambahkan atau perbarui test di `tests/Unit` dan `tests/Feature` untuk setiap logika baru atau perbaikan bug.
- Jalankan `php artisan test` dan pastikan **0 failed, 0 errors**.
- Periksa kueri database pada halaman daftar (`/dashboard`, `/vehicles`, `/inspections`) untuk memastikan tidak ada masalah *N+1 Query* (wajib gunakan *eager loading* `with(['vehicle', 'inspector', 'tireItems'])`).

### Tahap 4: Sinkronisasi Dokumentasi
- Perbarui status checklist `[ ]` menjadi `[x]` pada `PROGRESS.md` setelah fitur terverifikasi lulus uji.

---

## 3. Guardrails Anti-Regresi & Larangan Keras

Agent **dilarang keras** melakukan tindakan-tindakan berikut:

| Kategori | Larangan Keras (*Anti-Pattern*) | Standar Pengganti Wajib |
| :--- | :--- | :--- |
| **Logika Bisnis** | Menulis rumus ambang batas tekanan angin atau kedalaman tapak langsung di dalam Controller, Blade, atau JavaScript saja. | Seluruh kalkulasi resmi terpusat di `App\Services\TireEvaluationService`. Pratinjau Alpine.js hanya bersifat bantu (*assistive preview*). |
| **Integritas Data Uji** | Mengubah nilai parameter `tire_standards` secara langsung tanpa menyimpan salinan aturan pada transaksi inspeksi. | Wajib menyalin *snapshot* standar aktif ke kolom `standard_snapshot_json` pada tabel `inspections` saat transaksi dibuat. |
| **Riwayat Pengujian** | Membuat fitur *edit* nilai pengukuran atau *delete* pada rekaman `inspections` yang sudah tersimpan. | Data pengujian bersifat *append-only* (immutable). Jika ada kesalahan input petugas, buat sesi pengujian baru atau catatan audit resmi. |
| **Penghapusan Master** | Menggunakan `cascadeOnDelete()` dari `vehicles` atau `users` ke `inspections`. | Wajib menggunakan `restrictOnDelete()` dan `SoftDeletes` pada master data agar riwayat pengujian tidak pernah kehilangan referensi kendaraan/petugas. |
| **Otorisasi & RBAC** | Mengandalkan penyembunyian tombol di menu Blade (`@if(auth()->user()->isAdmin())`) tanpa proteksi backend. | Wajib memproteksi rute dengan middleware `role:admin` **dan** otorisasi pada `FormRequest::authorize()` / `Policy`. |
| **Presisi Angka** | Menggunakan tipe `float` PHP atau `FLOAT`/`DOUBLE` MySQL untuk tekanan ban dan kedalaman tapak. | Gunakan tipe `DECIMAL(6,2)` / `DECIMAL(4,2)` di MySQL dan `round($val, 2)` / `bcmath` pada kalkulasi konversi. |
| **Cetak & PDF** | Menggunakan library grafik berbasis Canvas/JS untuk laporan cetak `/inspections/{id}/report` atau DomPDF. | Gunakan HTML semantik + CSS murni (`@media print` dan inline/embedded CSS DomPDF) agar hasil cetak 100% identik dan deterministik. |

---

## 4. Aturan Pengelolaan State & Siklus Hidup Data

### 4.1 State Sesi Pengguna & Aktivasi Akun (`/users` & `/login`)
- Ketika **Admin/Supervisor** mengubah status akun petugas menjadi nonaktif (`is_active = false`), petugas tersebut tidak boleh tetap bisa menginput data meskipun masih memiliki *cookie* sesi aktif di browser.
- Middleware `EnsureUserIsActive` wajib berjalan pada setiap request terautentikasi: jika `!auth()->user()->is_active`, sistem segera memanggil `Auth::logout()`, melakukan invalidasi sesi, dan mengarahkan ke `/login` dengan pesan error akun dinonaktifkan.

### 4.2 State Form Dinamis Pemeriksaan Ban (`/inspections/create`)
- Jumlah baris input ban pada form inspeksi harus menyesuaikan konfigurasi kendaraan yang dipilih (`tire_count` / jumlah sumbu `axle_count`), misalnya:
  - **4 Roda** (Mobil Penumpang / Pick-up): `FL` (Depan Kiri), `FR` (Depan Kanan), `RL` (Belakang Kiri), `RR` (Belakang Kanan).
  - **6 Roda** (Truk Engkel / Bus Sedang): `FL`, `FR`, `RL_IN` (Belakang Kiri Dalam), `RL_OUT` (Belakang Kiri Luar), `RR_IN` (Belakang Kanan Dalam), `RR_OUT` (Belakang Kanan Luar).
  - **10 Roda / Konfigurasi Khusus**: Mendukung sumbu tengah/belakang ganda serta opsi ban cadangan (`SPARE`) bila diaktifkan.
- Jika petugas mengganti pilihan kendaraan di tengah pengisian form, state baris ban di Alpine.js harus di-reset bersih mengikuti konfigurasi kendaraan baru agar tidak tersisa input posisi ban dari kendaraan sebelumnya.

### 4.3 State Standar Kelayakan Ban (`/tire-standards`)
- Untuk setiap `vehicle_category`, hanya boleh ada **satu** rekaman standar yang berstatus aktif (`is_active = true`).
- Ketika Admin memperbarui standar kelayakan, sistem menyimpan perubahan dalam transaksi database dan mencatat perubahan nilai lama vs nilai baru ke tabel `audit_logs` beserta ID admin dan waktu perubahan.

---

## 5. Matriks Penanganan Edge Case (Validasi Ban & Laporan)

Agent wajib mengimplementasikan penanganan eksplisit untuk seluruh skenario *edge case* berikut:

### 5.1 Edge Case Logika Evaluasi Ban (`TireEvaluationService`)

1. **Nilai Tepat pada Batas Ambang (*Boundary Values*):**
   - **Kedalaman Tapak:** Jika standar minimum adalah `1.00 mm` dan batas peringatan (*warning*) adalah `1.60 mm`:
     - `tread_depth_mm < 1.00` (misal `0.99 mm`) -> `TIDAK_LAYAK`
     - `1.00 <= tread_depth_mm < 1.60` (misal `1.00 mm` atau `1.59 mm`) -> `PERLU_PERHATIAN`
     - `tread_depth_mm >= 1.60` (misal `1.60 mm`) -> `LAYAK`
   - **Tekanan Angin:** Jika standar `min_pressure_psi = 30.00`, `max_pressure_psi = 35.00`, dan `pressure_tolerance_percent = 10%` (toleransi `3.00 PSI` di bawah min / `3.50 PSI` di atas max):
     - Di dalam rentang `[30.00, 35.00]` -> `LAYAK`
     - Di dalam zona toleransi (`[27.00, 29.99]` atau `[35.01, 38.50]`) -> `PERLU_PERHATIAN`
     - Di luar zona toleransi (`< 27.00` atau `> 38.50`) -> `TIDAK_LAYAK`
2. **Hierarki Dominasi Status (*Worst-Case Precedence*):**
   - Satu ban memiliki 3 sub-evaluasi: tekanan angin, kedalaman tapak, dan kondisi *sidewall*.
   - Urutan keparahan status: `TIDAK_LAYAK` (Level 3) > `PERLU_PERHATIAN` (Level 2) > `LAYAK` (Level 1).
   - Contoh: Jika tekanan angin `LAYAK` dan kedalaman tapak `LAYAK`, tetapi kondisi *sidewall* adalah `benjol` atau `sobek` (yang diatur `TIDAK_LAYAK` di `sidewall_rules`), maka status item ban wajib `TIDAK_LAYAK`.
3. **Agregasi Status Keseluruhan Kendaraan (`overall_status`):**
   - Status akhir kendaraan diambil dari status terparah di antara seluruh ban terpasang yang diperiksa:
     - Minimal 1 ban `TIDAK_LAYAK` -> `overall_status = TIDAK_LAYAK`.
     - Tidak ada ban `TIDAK_LAYAK`, tetapi minimal 1 ban `PERLU_PERHATIAN` -> `overall_status = PERLU_PERHATIAN`.
     - Seluruh ban berstatus `LAYAK` -> `overall_status = LAYAK`.
4. **Konversi Satuan Tekanan Angin (`PSI` <-> `kPa`):**
   - Faktor konversi baku: `1 PSI = 6.89476 kPa` (`1 kPa = 0.145038 PSI`).
   - Petugas dapat memilih satuan input `PSI` atau `kPa` di form. Server akan mengonversi nilai input ke satuan pasangannya (`round($val, 2)`) dan mengevaluasi terhadap standar dalam satuan basis yang sama (`PSI`) agar tidak terjadi bias pembulatan.
5. **Standar Kelayakan Belum Dikonfigurasi untuk Kategori Kendaraan:**
   - Jika tidak ditemukan baris `tire_standards` aktif untuk `vehicle_category` milik kendaraan yang dipilih, `InspectionService` wajib melempar domain exception (`MissingTireStandardException`) dan menampilkan pesan informatif kepada petugas agar menghubungi Admin PKB—bukan menampilkan error sistem `500 Trying to access property on null`.

### 5.2 Edge Case Input Form & Integritas Transaksi

6. **Duplikasi Posisi Ban dalam Satu Sesi Inspeksi:**
   - Validasi `StoreInspectionRequest` wajib menggunakan aturan `distinct` pada array `tires.*.tire_position` sehingga tidak mungkin tersimpan dua rekaman `FL` dalam satu dokumen pengujian.
7. **Pencegahan Double-Submit (*Idempotency*):**
   - Tombol simpan pada `/inspections/create` wajib dinonaktifkan secara visual saat proses submit berlangsung (`x-bind:disabled="submitting"`), dan backend memvalidasi agar kendaraan yang sama tidak memiliki dua inspeksi identik dalam rentang waktu kurang dari 30 detik.
8. **Input Angka Ekstrem / Tidak Masuk Akal (*Sanity Bounds*):**
   - Tolak input tekanan angin `< 0` atau `> 200 PSI` (`> 1380 kPa`), serta kedalaman tapak `< 0` atau `> 30.00 mm` sebelum masuk ke kalkulasi kelayakan untuk mencegah kesalahan ketik petugas (typo).

### 5.3 Edge Case Laporan Digital & Cetak PDF (`/inspections/{id}/report`)

9. **Tata Letak Multi-Ban (6 hingga 12 Roda) pada Kertas A4:**
   - Tabel rincian ban wajib menggunakan aturan CSS `tr { break-inside: avoid; page-break-inside: avoid; }` dan `thead { display: table-header-group; }` sehingga jika daftar roda melampaui satu halaman A4, baris data tidak terpotong di tengah dan header tabel otomatis berulang di halaman berikutnya.
10. **Catatan Visual Panjang & Karakter Khusus:**
    - Kolom catatan pemeriksaan pada tabel cetak wajib memakai `word-wrap: break-word; overflow-wrap: break-word;` agar teks panjang tanpa spasi tidak merusak lebar margin kertas A4.
11. **Nama Petugas yang Sudah Nonaktif di Laporan Lama:**
    - Laporan historis tetap menampilkan nama lengkap dan NIP/NRP petugas penguji yang bertugas saat inspeksi dilakukan (mengambil relasi termasuk user nonaktif/terhapus lunak via `withTrashed()`).

---

## 6. Protokol Handoff Antar Sesi Kerja

Apabila pekerjaan terbagi ke dalam beberapa sesi interaksi atau berganti agent, wajib mengikuti protokol serah terima berikut sebelum mengakhiri sesi:

### 6.1 Checklist Penutupan Sesi
1. Pastikan tidak ada file setengah jadi yang menyebabkan *syntax error* PHP atau *build error* Vite.
2. Jalankan `php artisan test` dan pastikan seluruh test yang sudah ada tetap lulus.
3. Jalankan `git status` untuk memastikan tidak ada file sementara (`dump.sql`, `.env` sensitif, atau file debug) yang ikut ter-stage.
4. Perbarui `PROGRESS.md` dengan mencentang sub-tugas yang telah selesai.

### 6.2 Format Catatan Handoff Standar
Pada bagian akhir `PROGRESS.md` (atau ringkasan akhir sesi), tuliskan status serah terima dengan format ringkas berikut:

```markdown
### Handoff Log — [YYYY-MM-DD HH:MM]
- **Fase & Modul Selesai:** [Misal: Fase 2 — Migrasi MySQL, Seeder Standar PKB, & CRUD Kendaraan]
- **File Kunci yang Dibuat/Diubah:** [Daftar path file utama]
- **Status Pengujian:** [Misal: `php artisan test` — 18 passed (42 assertions)]
- **Langkah Berikutnya:** [Tugas spesifik pertama yang harus dikerjakan sesi selanjutnya]
- **Catatan / Perhatian Khusus:** [Misal: Konfigurasi DomPDF memerlukan ekstensi PHP `gd` aktif]
```