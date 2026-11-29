<?php

namespace Tests\Feature\Console;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** php artisan akun:buat-admin: Admin pertama di server baru. */
class BuatAkunAdminTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI_KUAT = 'KataSandiKuat#2026';

    private function jalankan(string $nama = 'Admin Baru', string $nik = 'a-1234', string $email = 'Admin.Baru@contoh.test', string $sandi = self::SANDI_KUAT, ?string $ulang = null)
    {
        return $this->artisan('akun:buat-admin')
            ->expectsQuestion('Nama lengkap', $nama)
            ->expectsQuestion('NIK', $nik)
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', $sandi)
            ->expectsQuestion('Ulangi kata sandi', $ulang ?? $sandi);
    }

    public function test_membuat_admin_aktif_tanpa_section_dengan_data_ternormalisasi(): void
    {
        $this->jalankan()->assertSuccessful();

        $admin = User::where('email', 'admin.baru@contoh.test')->firstOrFail(); // email huruf kecil
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(StatusAkun::Aktif, $admin->status);
        $this->assertNull($admin->id_bagian);
        $this->assertSame('A-1234', $admin->nik); // NIK huruf besar, seperti login dan registrasi
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_sandi_disimpan_sebagai_hash(): void
    {
        $this->jalankan()->assertSuccessful();

        $admin = User::where('nik', 'A-1234')->firstOrFail();
        $this->assertNotSame(self::SANDI_KUAT, $admin->getAuthPassword());
        $this->assertTrue(Hash::check(self::SANDI_KUAT, $admin->getAuthPassword()));
    }

    public function test_admin_yang_dibuat_dapat_login_lewat_api(): void
    {
        $this->jalankan()->assertSuccessful();

        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Referer' => 'http://localhost:3000/'])
            ->postJson('/api/auth/login', ['login' => 'admin.baru@contoh.test', 'password' => self::SANDI_KUAT])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_nama_nik_dan_email_dapat_diberikan_lewat_opsi(): void
    {
        $this->artisan('akun:buat-admin', ['--nama' => 'Admin Opsi', '--nik' => 'OPS-1', '--email' => 'opsi@contoh.test'])
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', self::SANDI_KUAT)
            ->expectsQuestion('Ulangi kata sandi', self::SANDI_KUAT)
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'opsi@contoh.test', 'role' => 'admin']);
    }

    public function test_menolak_sandi_yang_kurang_dari_dua_belas_karakter(): void
    {
        $this->jalankan(sandi: 'Pendek#12')->expectsOutputToContain('minimal 12 karakter')->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_menolak_bila_pengulangan_sandi_berbeda(): void
    {
        $this->jalankan(ulang: 'SandiLain#2026xx')->expectsOutputToContain('tidak sama')->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_menolak_email_dan_nik_yang_sudah_dipakai(): void
    {
        User::factory()->create(['email' => 'admin.baru@contoh.test', 'nik' => 'A-1234']);

        $this->jalankan()->assertFailed();

        $this->assertSame(1, User::count());
    }

    public function test_menolak_email_di_luar_domain_yang_diizinkan(): void
    {
        config(['register.allowed_email_domains' => ['perusahaan.test']]);

        $this->jalankan(email: 'orang@lain.test')->assertFailed();
        $this->assertSame(0, User::count());

        $this->jalankan(nik: 'B-5678', email: 'orang@perusahaan.test')->assertSuccessful();
        $this->assertSame(1, User::count());
    }

    public function test_menolak_format_nik_yang_tidak_sah(): void
    {
        $this->jalankan(nik: '!!')->expectsOutputToContain('NIK')->assertFailed();

        $this->assertSame(0, User::count());
    }
}
