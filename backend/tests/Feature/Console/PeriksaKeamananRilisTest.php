<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** php artisan keamanan:periksa: konfigurasi penerapan (K-3, K-4). */
class PeriksaKeamananRilisTest extends TestCase
{
    use RefreshDatabase;

    /** Konfigurasi yang benar untuk produksi; tiap tes merusak satu nilai saja. */
    private function konfigurasiAman(): void
    {
        $koneksi = config('database.default');

        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.url' => 'https://api.contoh.co.id',
            'logging.channels.single.level' => 'warning',
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.domain' => '.contoh.co.id',
            'sanctum.stateful' => ['app.contoh.co.id'],
            'cors.allowed_origins' => ['https://app.contoh.co.id'],
            'register.allowed_email_domains' => ['contoh.co.id'],
            'register.default_status' => 'aktif',
            'register.password' => ['min' => 8, 'mixed_case' => true, 'numbers' => true, 'symbols' => false],
            "database.connections.{$koneksi}.username" => 'ism_app',
            "database.connections.{$koneksi}.password" => 'rahasia',
        ]);

        User::factory()->admin()->create(['email' => 'admin@contoh.co.id']);
    }

    public function test_konfigurasi_produksi_yang_benar_lolos(): void
    {
        $this->konfigurasiAman();

        $this->artisan('keamanan:periksa')
            ->expectsOutputToContain('Semua pemeriksaan wajib lolos')
            ->assertSuccessful();
    }

    /** @return array<string, array{array<string,mixed>, string}> */
    public static function konfigurasiBerbahaya(): array
    {
        return [
            'debug menyala' => [['app.debug' => true], 'APP_DEBUG'],
            'bukan produksi' => [['app.env' => 'local'], 'APP_ENV'],
            'tanpa kunci aplikasi' => [['app.key' => ''], 'APP_KEY'],
            'URL bukan HTTPS' => [['app.url' => 'http://api.contoh.co.id'], 'APP_URL'],
            'cookie tidak Secure (K-4)' => [['session.secure' => null], 'SESSION_SECURE_COOKIE'],
            'domain sesi localhost (K-4)' => [['session.domain' => 'localhost'], 'SESSION_DOMAIN'],
            'stateful memuat localhost (K-4)' => [['sanctum.stateful' => ['app.contoh.co.id', 'localhost:3000']], 'SANCTUM_STATEFUL_DOMAINS'],
            'CORS ke localhost (K-4)' => [['cors.allowed_origins' => ['http://localhost:3000']], 'FRONTEND_URL'],
            'pendaftaran terbuka dan langsung aktif (K-3)' => [['register.allowed_email_domains' => [], 'register.default_status' => 'aktif'], 'Pendaftaran akun'],
            'status bawaan tidak sah dianggap aktif (K-3)' => [['register.allowed_email_domains' => [], 'register.default_status' => 'sembarang'], 'Pendaftaran akun'],
        ];
    }

    /**
     * @param  array<string,mixed>  $rusak
     */
    #[DataProvider('konfigurasiBerbahaya')]
    public function test_nilai_berbahaya_menggagalkan_pemeriksaan(array $rusak, string $judul): void
    {
        $this->konfigurasiAman();
        config($rusak);

        $this->artisan('keamanan:periksa')
            ->expectsOutputToContain($judul)
            ->assertFailed();
    }

    public function test_email_pribadi_diizinkan_bila_akun_baru_menunggu_persetujuan_admin(): void
    {
        $this->konfigurasiAman();
        config(['register.allowed_email_domains' => [], 'register.default_status' => 'nonaktif']);

        $this->artisan('keamanan:periksa')
            ->expectsOutputToContain('disetujui Admin')
            ->assertSuccessful();
    }

    public function test_domain_dibatasi_lolos_walau_akun_baru_langsung_aktif(): void
    {
        $this->konfigurasiAman();
        config(['register.allowed_email_domains' => ['contoh.co.id'], 'register.default_status' => 'aktif']);

        $this->artisan('keamanan:periksa')->assertSuccessful();
    }

    public function test_database_root_atau_tanpa_sandi_menggagalkan(): void
    {
        $this->konfigurasiAman();
        $koneksi = config('database.default');
        config(["database.connections.{$koneksi}.driver" => 'mysql', "database.connections.{$koneksi}.username" => 'root']);

        $this->artisan('keamanan:periksa')->expectsOutputToContain('Pengguna database')->assertFailed();
    }

    public function test_akun_contoh_yang_tersisa_menggagalkan(): void
    {
        $this->konfigurasiAman();
        User::factory()->create(['email' => 'admin@sbi.test']);

        $this->artisan('keamanan:periksa')->expectsOutputToContain('Akun contoh')->assertFailed();
    }

    public function test_tanpa_admin_aktif_menggagalkan(): void
    {
        $this->konfigurasiAman();
        User::query()->delete();

        $this->artisan('keamanan:periksa')->expectsOutputToContain('akun:buat-admin')->assertFailed();
    }

    public function test_kompleksitas_sandi_hanya_peringatan_bukan_kegagalan(): void
    {
        $this->konfigurasiAman();
        config(['register.password' => ['min' => 8, 'mixed_case' => false, 'numbers' => false, 'symbols' => false]]);

        $this->artisan('keamanan:periksa')
            ->expectsOutputToContain('PERINGATAN')
            ->assertSuccessful();
    }
}
