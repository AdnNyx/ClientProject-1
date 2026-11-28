# Sistem Informasi Digitalisasi Pemeriksaan Kondisi Ban (PKB)

Aplikasi web berbasis **Laravel 11 Fullstack** dan **MySQL** untuk mendigitalisasi proses pemeriksaan fisik kondisi ban pada unit Pengujian Kendaraan Bermotor (PKB), mulai dari pencatatan parameter fisik roda, evaluasi otomatis kelayakan berdasarkan standar teknis, pencatatan riwayat pengujian, hingga pencetakan laporan resmi A4 dan PDF.

## Teknologi yang Digunakan
- **Backend:** PHP 8.2+, Laravel 11.x
- **Database:** MySQL 8.0 (`InnoDB`, `utf8mb4`)
- **Frontend:** Blade Templates, Tailwind CSS 3.4+, Alpine.js 3.x, Vite
- **Export PDF:** `barryvdh/laravel-dompdf`

## Fitur Utama Berdasarkan Peran
1. **Petugas Penguji (`petugas`):**
   - Mengelola data master kendaraan (`No. Uji KIR`, `No. Polisi`, `No. Rangka`, kategori & konfigurasi sumbu/roda).
   - Menginput hasil pengukuran ban per posisi roda (`FL`, `FR`, `RL`, `RR`, ganda, dan cadangan): tekanan angin (`PSI`/`kPa`), kedalaman tapak (`mm`), dan kondisi *sidewall*.
   - Mendapatkan status kelayakan otomatis (`LAYAK`, `PERLU_PERHATIAN`, `TIDAK_LAYAK`) beserta alasan teknis penyimpangan.
   - Menelusuri riwayat pengujian dan mencetak/mengunduh laporan resmi format A4 / PDF.
2. **Admin / Supervisor PKB (`admin`):**
   - Seluruh hak akses Petugas Penguji.
   - Mengonfigurasi parameter standar kelayakan ban per kategori kendaraan dan aturan dampak *sidewall* (dilengkapi *audit log* dan *historical snapshot* pada setiap transaksi pengujian).
   - Mengelola akun pengguna, peran, dan status aktif petugas.
   - Memantau ringkasan statistik dan rasio kelayakan pada Dashboard.

## Cara Menjalankan di Lokal

1. **Clone Repositori**
   ```bash
   git clone [https://github.com/AdnNyx/ClientProject-1.git](https://github.com/AdnNyx/ClientProject-1.git)
   cd ClientProject-1
   ```

2. **Instal Dependensi PHP & Node.js**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Environment & Database**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buat database MySQL baru bernama `pkb_tire_inspection`, sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di file `.env`, lalu jalankan migrasi beserta data awal:
   ```bash
   php artisan migrate --seed
   ```

4. **Jalankan Aplikasi**
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi melalui browser di `http://127.0.0.1:8000`.

## Akun Bawaan (Seeder)
| Peran | Username | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin / Supervisor PKB** | `admin` | `admin@pkb.go.id` | `password` *(sesuaikan dengan seeder)* |
| **Petugas Penguji** | `petugas1` | `petugas1@pkb.go.id` | `password` *(sesuaikan dengan seeder)* |