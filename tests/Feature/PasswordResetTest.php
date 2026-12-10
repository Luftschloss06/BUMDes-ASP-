<?php

namespace Tests\Feature;

use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    public function test_login_page_links_to_forgot_password_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('password.request'), false)
            ->assertSee('Lupa kata sandi?', false);
    }

    public function test_forgot_password_page_can_be_opened(): void
    {
        $this->get('/lupa-sandi')
            ->assertOk()
            ->assertSee('Lupa Kata Sandi')
            ->assertSee('Langkah 1 dari 2')
            ->assertSee('name="username"', false)
            ->assertSee('name="email"', false);
    }

    public function test_forgot_password_requires_username_and_email(): void
    {
        $this->from('/lupa-sandi')
            ->post('/lupa-sandi', [])
            ->assertRedirect('/lupa-sandi')
            ->assertSessionHasErrors(['username', 'email']);
    }

    public function test_reset_page_without_session_redirects_to_forgot_password(): void
    {
        $this->get('/reset-sandi')
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');
    }

    public function test_reset_page_with_verified_session_is_shown(): void
    {
        $this->withSession([
            'pemulihan_sandi' => [
                'pengguna_id' => 1,
                'username' => 'pengelola.bd01',
                'token' => 'token-uji',
                'kedaluwarsa' => now()->addMinutes(10)->timestamp,
            ],
        ]);

        $this->get('/reset-sandi')
            ->assertOk()
            ->assertSee('Buat Kata Sandi Baru')
            ->assertSee('pengelola.bd01')
            ->assertSee('value="token-uji"', false);
    }

    public function test_expired_reset_session_redirects_to_forgot_password(): void
    {
        $this->withSession([
            'pemulihan_sandi' => [
                'pengguna_id' => 1,
                'username' => 'pengelola.bd01',
                'token' => 'token-uji',
                'kedaluwarsa' => now()->subMinute()->timestamp,
            ],
        ]);

        $this->get('/reset-sandi')
            ->assertRedirect(route('password.request'))
            ->assertSessionMissing('pemulihan_sandi');
    }

    public function test_reset_rejects_invalid_token(): void
    {
        $this->withSession([
            'pemulihan_sandi' => [
                'pengguna_id' => 1,
                'username' => 'pengelola.bd01',
                'token' => 'token-asli',
                'kedaluwarsa' => now()->addMinutes(10)->timestamp,
            ],
        ]);

        $this->post('/reset-sandi', [
            'token' => 'token-palsu',
            'password' => 'sandiBaru123',
            'password_confirmation' => 'sandiBaru123',
        ])->assertRedirect(route('password.request'));

        $this->assertNull(session('pemulihan_sandi'));
    }

    public function test_reset_validates_new_password(): void
    {
        $this->withSession([
            'pemulihan_sandi' => [
                'pengguna_id' => 1,
                'username' => 'pengelola.bd01',
                'token' => 'token-uji',
                'kedaluwarsa' => now()->addMinutes(10)->timestamp,
            ],
        ]);

        $this->from('/reset-sandi')
            ->post('/reset-sandi', [
                'token' => 'token-uji',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect('/reset-sandi')
            ->assertSessionHasErrors(['password']);
    }
}
