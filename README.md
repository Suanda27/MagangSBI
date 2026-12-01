# ISM System (Internal Service Management)

Sistem layanan internal **PT Sumitomo Wiring Systems Batam Indonesia**. Karyawan mengajukan tiket permintaan layanan, PIC section mengerjakannya, dan semua pihak memantau statusnya dalam satu aplikasi web, menggantikan permintaan yang sebelumnya tersebar lewat kertas, telepon, dan pesan.

Dikerjakan sebagai proyek magang Politeknik Negeri Batam.

## Fitur

- **Pengajuan tiket** bertahap: section, kategori, layanan, lokasi (plant dan lantai), urgensi, dan lampiran (JPG, PNG, PDF). Nomor tiket dibuat otomatis, mis. `GA-2026-0001`.
- **Alur tiket** enam status: Diajukan, Sedang Diproses, Pending, Menunggu Konfirmasi, Selesai, Ditolak. Karyawan meninjau hasil kerja dan dapat meminta revisi. Tiket ditutup otomatis setelah 3 hari kerja.
- **Notifikasi** di lonceng untuk setiap perubahan status.
- **Laporan dan ekspor** (ringkasan, tren, rekap) ke Excel, PDF, dan CSV.
- **Akses sesuai peran** dan jejak aktivitas pada setiap tiket.

## Empat peran

| Peran | Tugas utama |
|---|---|
| Karyawan | Mengajukan dan memantau tiket, meninjau hasil kerja PIC |
| PIC | Menerima antrean section sendiri, mengubah status, mengirim bukti pekerjaan |
| Supervisor | Memantau tiket section, membaca laporan, mengekspor rekap |
| Admin | Mengelola pengguna, PIC, section, layanan, lokasi, dan pengaturan |

Lima section: Assembly (ASM), Human Resource (HR), Information System (IS), Production Engineering (PE), General Affairs (GA).

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend (`backend/`) | Laravel 13, PHP 8.4, Laravel Sanctum (sesi SPA), MariaDB/MySQL, dompdf, OpenSpout |
| Frontend (`frontend/`) | Next.js 16, React 19, Tailwind CSS 4, TypeScript |

## Struktur repo

```text
backend/    API Laravel (aturan bisnis, hak akses, ekspor, tes)
frontend/   Aplikasi Next.js (tampilan semua peran)
docs/       Dokumen API, keamanan, ekspor, dan daftar periksa UAT
PRD.MD      Kebutuhan produk yang berlaku
RINGKASAN-PRD.md   Versi PRD yang lebih mudah dibaca
PEMBAGIAN-TUGAS.md Pembagian kerja tim
```

## Menjalankan di komputer lokal

Prasyarat: PHP 8.4 atau lebih baru, Composer, Node.js 20 atau lebih baru, dan MariaDB/MySQL.

**Backend**

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Buat database (nama bawaan: magang_sbi_db), sesuaikan DB_* di .env bila perlu
php artisan migrate --seed
php artisan serve
```

**Frontend**

```bash
cd frontend
npm install
cp .env.example .env.local
npm run dev
```

Buka `http://localhost:3000` (gunakan `localhost`, bukan `127.0.0.1`, supaya cookie sesi terbaca). Akun contoh untuk pengujian lokal ada di [docs/uat-checklist.md](docs/uat-checklist.md). Data awal dan tiket contoh hanya dibuat di lingkungan lokal; seeder menolak berjalan di produksi.

## Pengujian

```bash
cd backend
php artisan test
```

Pengujian dari sudut pandang pengguna memakai [docs/uat-checklist.md](docs/uat-checklist.md).

## Dokumentasi

- [docs/api-auth.md](docs/api-auth.md), [api-pic.md](docs/api-pic.md), [api-admin.md](docs/api-admin.md), [api-supervisor.md](docs/api-supervisor.md): kontrak API per peran
- [docs/ekspor.md](docs/ekspor.md): ekspor Excel, PDF, dan CSV
- [docs/frontend-auth.md](docs/frontend-auth.md): alur login di frontend
- [docs/pemeriksaan-keamanan.md](docs/pemeriksaan-keamanan.md): hasil pemeriksaan keamanan dan daftar periksa produksi

## Penerapan ke server

Gunakan `backend/.env.production.example` sebagai acuan, lalu:

```bash
php artisan keamanan:periksa   # memeriksa konfigurasi produksi
php artisan akun:buat-admin    # membuat akun admin pertama
```

Pasang cron `php artisan schedule:run` setiap menit (untuk penutupan tiket otomatis), dan isi `NEXT_PUBLIC_BACKEND_URL` sebelum membangun frontend. Frontend dan backend harus berada di domain induk yang sama agar login berbasis cookie berfungsi.

## Tim

- **Muhammad Faiz Difa Suanda**: PIC dan Admin
- **Syifa**: Karyawan dan Supervisor
