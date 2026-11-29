<?php

namespace Tests\Feature\Seeder;

use App\Enums\StatusPermintaan;
use App\Models\Permintaan;
use App\Models\RiwayatPermintaan;
use App\Services\FileUploadService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TiketContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** php artisan db:seed --class=TiketContohSeeder: data contoh khusus lokal. */
class TiketContohSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(FileUploadService::DISK);
        $this->seed(DatabaseSeeder::class);
    }

    private function jalankanSebagaiLokal(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->seed(TiketContohSeeder::class);
    }

    public function test_menolak_berjalan_di_luar_lingkungan_lokal(): void
    {
        foreach (['production', 'staging', 'testing'] as $env) {
            $this->app->detectEnvironment(fn () => $env);

            try {
                (new TiketContohSeeder)->run(); // dipanggil langsung: db:seed di production meminta konfirmasi interaktif
                $this->fail("Seeder seharusnya menolak berjalan di {$env}.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('APP_ENV=local', $e->getMessage());
            }
        }

        $this->assertSame(0, Permintaan::count());
    }

    public function test_membuat_tiket_di_semua_status_dengan_riwayat_lengkap(): void
    {
        $this->jalankanSebagaiLokal();

        $this->assertGreaterThanOrEqual(20, Permintaan::count());

        // Semua enam status ada, supaya dashboard dan laporan tidak ada yang kosong.
        foreach (StatusPermintaan::cases() as $status) {
            $this->assertTrue(Permintaan::where('status', $status->value)->exists(), "Tidak ada tiket berstatus {$status->value}.");
        }

        // Setiap tiket punya riwayat, nomor unik, dan jejak waktu yang masuk akal.
        $this->assertSame(Permintaan::count(), Permintaan::distinct()->count('kode_tiket'));
        foreach (Permintaan::all() as $t) {
            $this->assertGreaterThan(0, RiwayatPermintaan::where('id_permintaan', $t->id)->count(), "{$t->kode_tiket} tanpa riwayat.");
            $this->assertTrue($t->created_at->lte(now()), "{$t->kode_tiket} dibuat di masa depan.");
            $this->assertTrue($t->updated_at->gte($t->created_at), "{$t->kode_tiket}: updated_at sebelum created_at.");

            if ($t->selesai_pada) {
                $this->assertTrue($t->selesai_pada->gte($t->created_at) && $t->selesai_pada->lte(now()), "{$t->kode_tiket}: waktu selesai tidak wajar.");
            }
        }
    }

    public function test_tiket_selesai_dan_ditolak_punya_penanda_waktu_serta_pic(): void
    {
        $this->jalankanSebagaiLokal();

        foreach (Permintaan::where('status', StatusPermintaan::Completed->value)->get() as $t) {
            $this->assertNotNull($t->selesai_pada, "{$t->kode_tiket} selesai tanpa selesai_pada.");
            $this->assertNotNull($t->id_pic);
        }

        foreach (Permintaan::where('status', StatusPermintaan::Rejected->value)->get() as $t) {
            $this->assertNotNull($t->ditolak_pada);
        }

        $this->assertTrue(Permintaan::where('status', StatusPermintaan::Submitted->value)->whereNull('id_pic')->exists(), 'Antrean tanpa PIC harus ada.');
    }

    public function test_tutup_otomatis_terjadi_sedikitnya_tiga_hari_setelah_hasil_dikirim(): void
    {
        $this->jalankanSebagaiLokal();

        $ditutup = RiwayatPermintaan::where('aksi', 'auto_closed')->get();
        $this->assertGreaterThanOrEqual(1, $ditutup->count());

        foreach ($ditutup as $r) {
            $t = Permintaan::findOrFail($r->id_permintaan);
            $this->assertSame(StatusPermintaan::Completed, $t->status);
            $this->assertTrue($t->dikirim_pada->copy()->addDays(3)->lte($t->selesai_pada), "{$t->kode_tiket} ditutup otomatis terlalu cepat.");
        }
    }

    public function test_dijalankan_ulang_tidak_menggandakan_data(): void
    {
        $this->jalankanSebagaiLokal();
        $jumlah = Permintaan::count();

        $this->app->detectEnvironment(fn () => 'local');
        $this->seed(TiketContohSeeder::class);

        $this->assertSame($jumlah, Permintaan::count());
    }

    public function test_tidak_menyentuh_database_yang_sudah_berisi_tiket(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $asli = Permintaan::factory()->create();

        $this->seed(TiketContohSeeder::class);

        $this->assertSame(1, Permintaan::count());
        $this->assertTrue(Permintaan::whereKey($asli->id)->exists());
    }
}
