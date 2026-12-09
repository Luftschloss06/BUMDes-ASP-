<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class LoginSessionTest extends TestCase
{
    public function test_login_page_is_never_cached_by_browser(): void
    {
        $response = $this->get('/login')->assertOk();

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));
        $response->assertHeader('Pragma', 'no-cache');
    }

    public function test_login_page_reloads_when_restored_from_bfcache(): void
    {
        $this->get('/login')->assertSee('pageshow', false);
    }

    public function test_expired_csrf_token_redirects_to_fresh_login(): void
    {
        $request = Request::create('/login', 'POST');
        $this->app->instance('request', $request);

        $response = $this->app->make(ExceptionHandler::class)
            ->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertTrue($response->isRedirect(route('login')));
        $this->assertSame('Sesi Anda berakhir. Silakan masuk kembali.', session('status'));
    }
}
