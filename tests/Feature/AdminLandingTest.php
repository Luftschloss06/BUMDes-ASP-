<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminLandingTest extends TestCase
{
    public function test_admin_is_redirected_to_bumdes_registration(): void
    {
        $this->assertSame('bumdes.create', config('bumdes.roles.admin.home'));
        $this->assertTrue(Route::has('bumdes.create'));
    }

    public function test_admin_dashboard_route_and_view_are_removed(): void
    {
        $this->assertFalse(Route::has('dashboard.admin'));
        $this->assertFileDoesNotExist(resource_path('views/dashboard/show.blade.php'));
    }
}
