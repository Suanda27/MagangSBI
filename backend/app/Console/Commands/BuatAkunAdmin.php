<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use App\Rules\DomainEmailDiizinkan;
use App\Rules\FormatNik;
use App\Support\PasswordPolicy;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat akun Admin yang sungguhan, terutama untuk Admin pertama di server baru (seeder akun contoh menolak berjalan
 * di luar lokal). Kata sandi hanya dimasukkan lewat isian tersembunyi, tidak pernah lewat argumen perintah, supaya tidak
 * tercatat di riwayat shell atau daftar proses.
 */
#[Signature('akun:buat-admin {--nama= : Nama lengkap} {--nik= : NIK} {--email= : Email} {--jabatan=Administrator Sistem : Jabatan}')]
#[Description('Buat akun Admin (kata sandi diminta lewat isian tersembunyi)')]
class BuatAkunAdmin extends Command
{
    /** Admin memegang seluruh sistem, jadi sandinya lebih panjang daripada kebijakan umum. */
    public const MIN_SANDI = 12;

    public function handle(): int
    {
        $nama = trim((string) ($this->option('nama') ?: $this->ask('Nama lengkap')));
        $nik = strtoupper(trim((string) ($this->option('nik') ?: $this->ask('NIK'))));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Email'))));
        $sandi = (string) $this->secret('Kata sandi (minimal '.self::MIN_SANDI.' karakter)');
        $ulang = (string) $this->secret('Ulangi kata sandi');

        $validator = Validator::make(
            ['name' => $nama, 'nik' => $nik, 'email' => $email, 'password' => $sandi, 'password_confirmation' => $ulang],
            [
                'name' => ['required', 'string', 'max:255'],
                'nik' => ['required', 'string', 'max:50', new FormatNik, Rule::unique('users', 'nik')],
                'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email'), new DomainEmailDiizinkan],
                'password' => ['required', 'string', 'confirmed', 'min:'.self::MIN_SANDI, PasswordPolicy::rule()],
            ],
            [
                'password.confirmed' => 'Kata sandi dan pengulangannya tidak sama.',
                'password.min' => 'Kata sandi Admin minimal '.self::MIN_SANDI.' karakter.',
                'email.unique' => 'Email sudah dipakai akun lain.',
                'nik.unique' => 'NIK sudah dipakai akun lain.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $nama,
            'nik' => $nik,
            'email' => $email,
            'password' => $sandi, // di-hash oleh cast 'hashed'
            'role' => Role::Admin,
            'id_bagian' => null, // Admin tidak terikat ke section
            'jabatan' => (string) $this->option('jabatan'),
            'status' => StatusAkun::Aktif,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun Admin dibuat: {$admin->email} (NIK {$admin->nik}). Login lewat aplikasi, lalu ganti sandi bila perlu.");

        return self::SUCCESS;
    }
}
