<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: Bagian → Layanan/Lokasi → Pengguna (butuh Bagian) → Pengaturan.
     * Semua seeder idempotent, jadi aman dijalankan ulang.
     *
     * Akun contoh (PenggunaSeeder) hanya dibuat di lokal dan tes. Di lingkungan lain hanya data master yang diisi;
     * Admin pertama dibuat dengan php artisan akun:buat-admin.
     */
    public function run(): void
    {
        $this->call([
            BagianSeeder::class,
            LayananSeeder::class,
            LokasiSeeder::class,
        ]);

        if (PenggunaSeeder::diizinkan()) {
            $this->call(PenggunaSeeder::class);
        } else {
            $this->command?->warn('Akun contoh dilewati karena APP_ENV bukan local. Buat Admin pertama: php artisan akun:buat-admin');
        }

        $this->call(PengaturanSeeder::class);
    }
}
