# Sistem Informasi Manajemen (SIM) - Permohonan Dokumen

Sistem informasi berbasis web untuk mengelola proses pengajuan permohonan dokumen kelayakan oleh perusahaan atau pemohon. Sistem ini dirancang dengan fokus pada UI/UX yang modern, performa tinggi, dan clean architecture.

## 🚀 Fitur Utama
- **Autentikasi & Otorisasi:** Menggunakan Laravel Sanctum dengan implementasi Role-Based Access Control (RBAC) (Pemohon & Penilai).
- **Dashboard Interaktif:** Visualisasi data menggunakan Chart.js dengan performa caching.
- **Manajemen Proyek:** Pengajuan, penyuntingan, dan penghapusan permohonan (Draft).
- **Manajemen Dokumen:** Unggah dokumen PDF dengan validasi format dan ukuran maksimal 10MB.
- **Workflow Persetujuan:** Penilai dapat menyetujui, menolak, atau meminta revisi permohonan.
- **Export Data:** Ekspor data proyek ke format CSV.
- **Performa Database:** Dioptimalkan dengan PostgreSQL, indexing pada kolom kritis (status, year, user_id), dan pagination.

## 💻 Tech Stack
- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Vue.js 3 (Composition API), Inertia.js, Tailwind CSS
- **Database:** PostgreSQL
- **Lingkungan Pengembangan:** Laravel Sail (Docker)

## 🛠️ Instalasi & Menjalankan Project

Pastikan sistem Anda sudah terinstal **Docker** dan **Docker Compose**.

1. **Kloning Repository**
   ```bash
   git clone <url-repository-anda>
   cd SIM
   ```

2. **Salin Environment Variables**
   ```bash
   cp .env.example .env
   ```
   Pastikan konfigurasi `DB_CONNECTION=pgsql` di dalam `.env`.

3. **Install Dependensi Composer via Sail Container**
   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       laravelsail/php82-composer:latest \
       composer install --ignore-platform-reqs
   ```

4. **Jalankan Docker Sail**
   ```bash
   ./vendor/bin/sail up -d
   ```

5. **Generate Application Key & Link Storage**
   ```bash
   ./vendor/bin/sail artisan key:generate
   ./vendor/bin/sail artisan storage:link
   ```

6. **Jalankan Migrasi & Database Seeder**
   ```bash
   ./vendor/bin/sail artisan migrate:fresh --seed
   ```
   *Seeder bawaan akan membuat 1 akun Pemohon, 1 akun Penilai, dan 50 data proyek percontohan.*

7. **Install & Compile Aset Frontend**
   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run build
   ```
   *Gunakan `npm run dev` jika ingin menjalankan di mode pengembangan.*

8. **Akses Aplikasi**
   Buka browser dan akses: `http://localhost`

## 🧪 Menguji Performa (Stress Test)
Untuk membuktikan bahwa sistem ini mampu menampung puluhan ribu data tanpa kendala performa (sesuai spesifikasi 10.000 proyek, 1.000 Pemohon, 1.000 Penilai), Anda dapat menjalankan Stress Test Seeder khusus:

```bash
./vendor/bin/sail artisan db:seed --class=StressTestSeeder
```
*Catatan: Proses ini mungkin membutuhkan waktu beberapa menit karena akan men-generate dan meng-insert belasan ribu record ke PostgreSQL secara batching.*

## 🔐 Kredensial Uji Coba (Default Seeder)

**Akun Pemohon:**
- **Email:** pemohon@test.com
- **Password:** password

**Akun Penilai:**
- **Email:** penilai@test.com
- **Password:** password

## 📂 Struktur Proyek & Clean Code
Proyek ini mengadopsi gaya penulisan PSR-12 dan struktur komponen Vue yang modular.
