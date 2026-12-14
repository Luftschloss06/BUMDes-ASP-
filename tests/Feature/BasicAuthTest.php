<?php

namespace Tests\Feature;

use Tests\TestCase;

class BasicAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'basic_auth.user' => 'gate',
            'basic_auth.pass' => 'rahasia-gate-123',
        ]);
    }

    public function test_dynamic_pages_require_basic_auth(): void
    {
        $this->get('/login')
            ->assertStatus(401)
            ->assertHeader('WWW-Authenticate');
    }

    public function test_correct_credentials_are_accepted(): void
    {
        $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('gate:rahasia-gate-123'),
        ])->get('/login')->assertOk();
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('gate:salah'),
        ])->get('/login')->assertStatus(401);
    }

    public function test_half_configuration_fails_closed(): void
    {
        config(['basic_auth.pass' => '']);

        $this->get('/login')->assertStatus(503);
    }

    public function test_gate_is_disabled_when_both_values_are_empty(): void
    {
        config([
            'basic_auth.user' => '',
            'basic_auth.pass' => '',
        ]);

        $this->get('/login')->assertOk();
    }
}
