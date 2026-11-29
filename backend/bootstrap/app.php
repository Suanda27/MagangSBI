<?php

use App\Http\Middleware\EnsureAkunAktif;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\TambahHeaderKeamanan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum mode SPA: request dari frontend memakai sesi cookie + CSRF.
        $middleware->statefulApi();

        // Header keamanan (anti-clickjacking, nosniff, CSP untuk JSON, HSTS bila HTTPS) di semua respons.
        $middleware->append(TambahHeaderKeamanan::class);

        // API murni: tidak ada halaman login di backend, jadi tamu tidak pernah dialihkan. Tanpa baris ini,
        // permintaan tanpa header "Accept: application/json" membuat framework mencari rute "login" yang tidak
        // ada lalu menjawab 500; sekarang menjadi 401 berformat JSON seperti yang dipakai frontend.
        $middleware->redirectGuestsTo(fn () => null);

        // Hak akses (Sprint 1 Langkah 3): dipakai pada route sebagai 'akun.aktif' dan 'role:pic'.
        $middleware->alias([
            'akun.aktif' => EnsureAkunAktif::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
