# Backend ISM System

API Laravel 13 (PHP 8.4) dengan Sanctum untuk sesi SPA. Gambaran proyek ada di [README utama](../README.md).

## Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve            # http://localhost:8000
```

Atur `DB_*`, `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, dan `SESSION_DOMAIN` di `.env`. Untuk server sungguhan pakai `.env.production.example`.

## Perintah khusus

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Menjalankan seluruh tes |
| `php artisan db:seed --class=TiketContohSeeder` | Mengisi tiket contoh (hanya `APP_ENV=local`) |
| `php artisan akun:buat-admin` | Membuat akun admin pertama |
| `php artisan keamanan:periksa` | Memeriksa konfigurasi sebelum rilis |
| `php artisan schedule:run` | Menutup tiket otomatis setelah 3 hari kerja (jadwalkan tiap menit) |
| `vendor/bin/pint` | Merapikan gaya kode |

## Aturan respons

Pelanggaran hak akses menghasilkan 403, pelanggaran alur status 409, dan kegagalan validasi 422. Permintaan tanpa login ke API dijawab 401 berbentuk JSON.

Kontrak API per peran ada di folder [`../docs`](../docs).
