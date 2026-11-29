<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pemeriksaan konfigurasi sebelum dan sesudah penerapan ke server sungguhan (docs/pemeriksaan-keamanan.md bagian 4).
 * Membaca nilai EFEKTIF aplikasi (config), jadi hasilnya sama dengan yang benar-benar dipakai. Berakhir dengan kode
 * gagal bila ada pemeriksaan GAGAL, sehingga bisa dipasang di skrip penerapan. Peringatan tidak menggagalkan.
 * Di lingkungan lokal beberapa pemeriksaan memang akan GAGAL; itu wajar.
 */
#[Signature('keamanan:periksa')]
#[Description('Periksa konfigurasi keamanan untuk penerapan produksi (gagal bila ada yang berbahaya)')]
class PeriksaKeamananRilis extends Command
{
    private const OK = 'OK';

    private const GAGAL = 'GAGAL';

    private const PERINGATAN = 'PERINGATAN';

    /** @var list<array{string,string,string}> */
    private array $hasil = [];

    public function handle(): int
    {
        $this->hasil = [];

        $this->periksaAplikasi();
        $this->periksaSesiDanDomain();
        $this->periksaRegistrasi();
        $this->periksaDatabaseDanAkun();
        $this->periksaServer();

        $this->table(['Status', 'Pemeriksaan', 'Keterangan'], array_map(
            fn (array $b) => [$this->beri($b[0]), $b[1], $b[2]],
            $this->hasil,
        ));

        $gagal = count(array_filter($this->hasil, fn ($b) => $b[0] === self::GAGAL));
        $peringatan = count(array_filter($this->hasil, fn ($b) => $b[0] === self::PERINGATAN));

        if (config('app.env') !== 'production') {
            $this->newLine();
            $this->line('Catatan: APP_ENV bukan production, jadi sebagian pemeriksaan memang gagal di lingkungan ini.');
        }

        $this->newLine();
        $this->line('Cron yang tidak bisa diperiksa dari sini: pastikan `schedule:run` berjalan tiap menit, kalau tidak tiket tidak ditutup otomatis.');

        if ($gagal > 0) {
            $this->error("{$gagal} pemeriksaan GAGAL, {$peringatan} peringatan. Perbaiki sebelum dipakai di server sungguhan.");

            return self::FAILURE;
        }

        $this->info("Semua pemeriksaan wajib lolos ({$peringatan} peringatan).");

        return self::SUCCESS;
    }

    private function periksaAplikasi(): void
    {
        $this->catat(config('app.env') === 'production', 'APP_ENV', 'harus "production" (sekarang "'.config('app.env').'")');
        $this->catat(config('app.debug') === false, 'APP_DEBUG', 'harus false; debug membuka jejak galat dan konfigurasi ke pengguna');
        $this->catat(filled(config('app.key')), 'APP_KEY', 'harus terisi (php artisan key:generate)');
        $this->catat(Str::startsWith((string) config('app.url'), 'https://'), 'APP_URL', 'harus HTTPS (sekarang "'.config('app.url').'")');
        $this->catat(! in_array(config('logging.channels.single.level'), ['debug', 'info'], true), 'LOG_LEVEL', 'sebaiknya warning atau error di produksi', peringatan: true);
        $this->catat(version_compare(PHP_VERSION, '8.4.1', '>='), 'Versi PHP', 'minimal 8.4.1 (sekarang '.PHP_VERSION.')');
        $this->catat(is_writable(storage_path()), 'Folder storage', 'harus dapat ditulis oleh pengguna web server');
        $this->catat(app()->configurationIsCached(), 'Cache konfigurasi', 'jalankan php artisan config:cache di produksi', peringatan: true);
    }

    private function periksaSesiDanDomain(): void
    {
        $this->catat(config('session.secure') === true, 'SESSION_SECURE_COOKIE', 'harus true agar cookie sesi hanya lewat HTTPS (K-4)');
        $this->catat(config('session.http_only') === true, 'SESSION_HTTP_ONLY', 'harus true agar cookie tidak terbaca JavaScript');
        $this->catat(in_array(config('session.same_site'), ['lax', 'strict'], true), 'SESSION_SAME_SITE', 'harus lax atau strict');

        $domain = (string) config('session.domain');
        $this->catat($domain !== '' && ! str_contains($domain, 'localhost'), 'SESSION_DOMAIN', 'harus domain produksi, bukan localhost (sekarang "'.$domain.'")');

        $lokal = array_values(array_filter(
            (array) config('sanctum.stateful'),
            fn ($d) => preg_match('/(^|\.)localhost|127\.0\.0\.1|::1/', (string) $d) === 1,
        ));
        $this->catat($lokal === [], 'SANCTUM_STATEFUL_DOMAINS', $lokal === [] ? 'hanya domain produksi' : 'masih memuat alamat lokal: '.implode(', ', $lokal));

        $asal = (array) config('cors.allowed_origins');
        $asalBahaya = array_values(array_filter($asal, fn ($o) => ! Str::startsWith((string) $o, 'https://') || str_contains((string) $o, 'localhost')));
        $this->catat($asal !== [] && $asalBahaya === [], 'FRONTEND_URL (CORS)', $asalBahaya === [] ? 'origin HTTPS' : 'harus URL HTTPS produksi, bukan: '.implode(', ', $asalBahaya));
    }

    private function periksaRegistrasi(): void
    {
        // Email pribadi boleh dipakai (domain tidak dibatasi), asalkan ada pagar lain: akun baru menunggu persetujuan Admin.
        $domain = (array) config('register.allowed_email_domains');
        $perluPersetujuan = StatusAkun::tryFrom((string) config('register.default_status')) === StatusAkun::Nonaktif;

        if ($domain !== []) {
            $this->catat(true, 'Pendaftaran akun (K-3)', 'dibatasi ke domain '.implode(', ', $domain));
        } elseif ($perluPersetujuan) {
            $this->catat(true, 'Pendaftaran akun (K-3)', 'domain email tidak dibatasi, tetapi akun baru nonaktif sampai disetujui Admin');
        } else {
            $this->catat(false, 'Pendaftaran akun (K-3)', 'domain tidak dibatasi DAN akun baru langsung aktif: siapa pun bisa mendaftar dan masuk. Isi REGISTER_ALLOWED_EMAIL_DOMAINS atau set REGISTER_DEFAULT_STATUS=nonaktif');
        }

        $sandi = (array) config('register.password');
        $this->catat(($sandi['min'] ?? 0) >= 8, 'Panjang sandi minimal', 'minimal 8 karakter (sekarang '.($sandi['min'] ?? '?').')');
        $this->catat(($sandi['mixed_case'] ?? false) && ($sandi['numbers'] ?? false), 'Kompleksitas sandi', 'disarankan REGISTER_PASSWORD_MIXED_CASE dan REGISTER_PASSWORD_NUMBERS true', peringatan: true);
    }

    private function periksaDatabaseDanAkun(): void
    {
        $nama = (string) config('database.default');
        $koneksi = (array) config("database.connections.{$nama}");

        if (($koneksi['driver'] ?? '') === 'sqlite') {
            $this->catat(true, 'Pengguna database', 'SQLite: tidak berlaku');
        } else {
            $akun = (string) ($koneksi['username'] ?? '');
            $this->catat($akun !== '' && $akun !== 'root' && filled($koneksi['password'] ?? null), 'Pengguna database', 'harus pengguna khusus aplikasi dengan sandi, bukan root atau tanpa sandi (sekarang "'.$akun.'")');
        }

        try {
            $contoh = User::query()->where('email', 'like', '%@sbi.test')->count();
            $this->catat($contoh === 0, 'Akun contoh (@sbi.test)', $contoh === 0 ? 'tidak ada' : "{$contoh} akun contoh bersandi bawaan masih ada: hapus atau nonaktifkan");

            $admin = User::query()->where('role', Role::Admin->value)->where('status', StatusAkun::Aktif->value)->count();
            $this->catat($admin > 0, 'Admin aktif', $admin > 0 ? "{$admin} akun Admin aktif" : 'belum ada: buat dengan php artisan akun:buat-admin');
        } catch (Throwable) {
            $this->catat(false, 'Database', 'tidak dapat dihubungi, akun tidak dapat diperiksa', peringatan: true);
        }
    }

    private function periksaServer(): void
    {
        $this->catat(! filter_var(ini_get('expose_php'), FILTER_VALIDATE_BOOLEAN), 'php.ini expose_php', 'sebaiknya Off agar versi PHP tidak diumumkan', peringatan: true);
    }

    /** Mencatat satu pemeriksaan; $peringatan = ketidaklolosan hanya peringatan, bukan kegagalan. */
    private function catat(bool $lolos, string $judul, string $detail, bool $peringatan = false): void
    {
        $this->hasil[] = [$lolos ? self::OK : ($peringatan ? self::PERINGATAN : self::GAGAL), $judul, $detail];
    }

    private function beri(string $status): string
    {
        return match ($status) {
            self::OK => '<info>OK</info>',
            self::PERINGATAN => '<comment>PERINGATAN</comment>',
            default => '<error>GAGAL</error>',
        };
    }
}
