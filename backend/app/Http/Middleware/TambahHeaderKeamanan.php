<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan standar untuk semua respons backend (API JSON dan unduhan berkas).
 *  - Tidak boleh dibingkai (clickjacking), tidak ada sniffing tipe isi, referer tidak dibocorkan.
 *  - Respons JSON dikunci penuh dengan CSP default-src 'none'; respons lain (mis. halaman awal, PDF) hanya dilarang dibingkai.
 *  - HSTS hanya dikirim bila permintaan datang lewat HTTPS, jadi tidak pernah mengunci localhost HTTP.
 *  - "X-Powered-By: PHP/x.y" dihapus agar versi PHP tidak diumumkan (di server tetap set expose_php=Off di php.ini).
 * Header yang sudah diisi lebih dulu (mis. nosniff pada unduhan lampiran) tidak ditimpa.
 */
class TambahHeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $json = str_contains((string) $response->headers->get('Content-Type'), 'json');

        $standar = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Content-Security-Policy' => $json ? "default-src 'none'; frame-ancestors 'none'" : "frame-ancestors 'none'",
        ];

        foreach ($standar as $nama => $nilai) {
            if (! $response->headers->has($nama)) {
                $response->headers->set($nama, $nilai);
            }
        }

        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}
