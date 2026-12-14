<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencegah browser menyimpan halaman dinamis di cache atau bfcache.
 *
 * Tanpa ini, tombol Back setelah logout dapat menampilkan form login lama
 * yang token CSRF-nya sudah tidak berlaku, sehingga submit menghasilkan
 * "419 Page Expired".
 */
class PreventResponseCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
