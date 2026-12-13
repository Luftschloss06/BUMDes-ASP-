<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\BasicAuth::class);
        $middleware->web(append: [\App\Http\Middleware\PreventResponseCache::class]);
        $middleware->alias(['role' => \App\Http\Middleware\CheckRole::class]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF kedaluwarsa (misalnya setelah logout lalu menekan Back)
        // diarahkan ke halaman login yang baru, bukan halaman 419 mentah.
        // Laravel mengubah TokenMismatchException menjadi HttpException 419
        // sebelum render callback dipanggil.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi Anda berakhir. Muat ulang halaman lalu coba lagi.',
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('status', 'Sesi Anda berakhir. Silakan masuk kembali.');
        });
    })->create();
