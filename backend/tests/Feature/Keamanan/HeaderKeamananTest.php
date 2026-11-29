<?php

namespace Tests\Feature\Keamanan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Header keamanan di semua respons backend (K-5). */
class HeaderKeamananTest extends TestCase
{
    use RefreshDatabase;

    public function test_respons_json_memuat_header_keamanan_dan_csp_terkunci(): void
    {
        $res = $this->getJson('/api/ping')->assertOk();

        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'DENY');
        $res->assertHeader('Referrer-Policy', 'no-referrer');
        $res->assertHeader('Permissions-Policy');
        $res->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        $this->assertFalse($res->headers->has('X-Powered-By'));
    }

    public function test_respons_galat_dan_tanpa_login_juga_memuat_header(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_respons_bukan_json_hanya_dilarang_dibingkai(): void
    {
        $res = $this->get('/')->assertOk();

        $res->assertHeader('Content-Security-Policy', "frame-ancestors 'none'");
        $res->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_hsts_hanya_dikirim_lewat_https(): void
    {
        $this->getJson('http://localhost/api/ping')->assertHeaderMissing('Strict-Transport-Security');

        $this->getJson('https://localhost/api/ping')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_header_yang_sudah_diisi_tidak_ditimpa(): void
    {
        Route::get('/uji-header', fn () => response('x')->header('X-Frame-Options', 'SAMEORIGIN'));

        $this->get('/uji-header')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
