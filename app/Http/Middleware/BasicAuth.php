<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BasicAuth
{
    /**
     * Gerbang HTTP Basic Auth opsional untuk seluruh halaman dinamis.
     *
     * Aktif bila BASIC_AUTH_USER dan BASIC_AUTH_PASS sama-sama diisi.
     * Bila keduanya kosong, middleware dilewati (cocok untuk pengembangan).
     * Bila hanya salah satu terisi, aplikasi menolak dengan 503 agar tidak
     * terbuka tanpa sengaja karena konfigurasi setengah jadi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) config('basic_auth.user', '');
        $pass = (string) config('basic_auth.pass', '');

        if ($user === '' && $pass === '') {
            return $next($request);
        }

        if ($user === '' || $pass === '') {
            return response('Layanan sedang tidak dapat diakses. Silakan hubungi administrator sistem.', 503);
        }

        $givenUser = (string) $request->getUser();
        $givenPass = (string) $request->getPassword();

        if (hash_equals($user, $givenUser) && hash_equals($pass, $givenPass)) {
            return $next($request);
        }

        return response('Autentikasi diperlukan.', 401, [
            'WWW-Authenticate' => 'Basic realm="BUMDes Desa Tirta", charset="UTF-8"',
        ]);
    }
}
