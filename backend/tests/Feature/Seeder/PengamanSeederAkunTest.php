<?php

namespace Tests\Feature\Seeder;

use App\Models\Bagian;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PenggunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/** Akun contoh bersandi bawaan tidak boleh pernah terbuat di luar lokal dan tes. */
class PengamanSeederAkunTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(string $env): void
    {
        $this->app->detectEnvironment(fn () => $env);
    }

    public function test_seeder_akun_menolak_berjalan_di_lingkungan_selain_lokal_dan_tes(): void
    {
        foreach (['production', 'staging', 'demo'] as $env) {
            $this->sebagai($env);

            try {
                (new PenggunaSeeder)->run();
                $this->fail("PenggunaSeeder seharusnya menolak berjalan di {$env}.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('akun:buat-admin', $e->getMessage());
            }
        }

        $this->assertSame(0, User::count());
    }

    public function test_database_seeder_di_produksi_hanya_mengisi_data_master_tanpa_akun(): void
    {
        $this->sebagai('production');

        app(DatabaseSeeder::class)->setContainer($this->app)->run();

        $this->assertGreaterThan(0, Bagian::count(), 'Data master tetap harus terisi.');
        $this->assertSame(0, User::count(), 'Tidak boleh ada akun contoh di produksi.');
        $this->assertDatabaseMissing('users', ['email' => 'admin@sbi.test']);
    }

    public function test_database_seeder_di_lokal_tetap_membuat_akun_contoh(): void
    {
        foreach (['local', 'testing'] as $env) {
            $this->sebagai($env);
            app(DatabaseSeeder::class)->setContainer($this->app)->run();

            $this->assertDatabaseHas('users', ['email' => 'admin@sbi.test', 'role' => 'admin']);
            $this->assertSame(18, User::count());
        }
    }
}
