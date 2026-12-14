<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    /**
     * @return array<int, string>
     */
    private function middlewareFor(string $routeName): array
    {
        $route = Route::getRoutes()->getByName($routeName);

        $this->assertNotNull($route, "Route {$routeName} tidak ditemukan.");

        return $route->gatherMiddleware();
    }

    private function userWithRole(string $kodePeran): User
    {
        $user = new User();
        $user->setRelation('peran', new Peran(['kode_peran' => $kodePeran]));

        return $user;
    }

    public function test_direktur_can_access_read_only_modules(): void
    {
        $readOnlyRoutes = [
            'daftar-tunggakan' => 'role:pengelola,direktur',
            'daftar-tunggakan.export' => 'role:pengelola,direktur',
            'laporan-transaksi-rinci' => 'role:pengelola,direktur',
            'laporan-transaksi-rinci.ekspor' => 'role:pengelola,direktur',
            'ekspor-laporan' => 'role:pengelola,direktur,pemdes',
            'ekspor-laporan.preview' => 'role:pengelola,direktur,pemdes',
            'ekspor-laporan.download' => 'role:pengelola,direktur,pemdes',
            'transaksi-keuangan.index' => 'role:pengelola,admin,direktur,pemdes',
            'transaksi-keuangan.show' => 'role:pengelola,admin,direktur,pemdes',
            'transaksi-keuangan.kuitansi' => 'role:pengelola,admin,direktur,pemdes',
            'transaksi-keuangan.lampiran.download' => 'role:pengelola,admin,direktur,pemdes',
        ];

        foreach ($readOnlyRoutes as $routeName => $expectedRole) {
            $this->assertContains(
                $expectedRole,
                $this->middlewareFor($routeName),
                "Route {$routeName} seharusnya mengizinkan {$expectedRole}."
            );
        }
    }

    public function test_pemdes_can_view_transactions_and_export_reports(): void
    {
        $readOnlyRoutes = [
            'transaksi-keuangan.index' => 'role:pengelola,admin,direktur,pemdes',
            'transaksi-keuangan.show' => 'role:pengelola,admin,direktur,pemdes',
            'transaksi-keuangan.kuitansi' => 'role:pengelola,admin,direktur,pemdes',
            'transaksi-keuangan.lampiran.download' => 'role:pengelola,admin,direktur,pemdes',
            'ekspor-laporan' => 'role:pengelola,direktur,pemdes',
            'ekspor-laporan.preview' => 'role:pengelola,direktur,pemdes',
            'ekspor-laporan.download' => 'role:pengelola,direktur,pemdes',
        ];

        foreach ($readOnlyRoutes as $routeName => $expectedRole) {
            $this->assertContains(
                $expectedRole,
                $this->middlewareFor($routeName),
                "Route {$routeName} seharusnya dapat diakses pemdes."
            );
        }
    }

    public function test_direktur_and_pemdes_cannot_access_mutation_routes(): void
    {
        $mutationRoutes = [
            'daftar-tunggakan.send-wa' => 'role:pengelola',
            'daftar-tunggakan.seal' => 'role:pengelola',
            'transaksi-keuangan.create' => 'role:pengelola,admin',
            'transaksi-keuangan.store' => 'role:pengelola,admin',
            'transaksi-keuangan.update' => 'role:pengelola,admin',
            'transaksi-keuangan.void' => 'role:pengelola,admin',
            'transaksi-keuangan.form.store' => 'role:pengelola,admin',
            'transaksi-keuangan.koreksi.edit' => 'role:pengelola,admin',
            'transaksi-keuangan.koreksi.update' => 'role:pengelola,admin',
            'transaksi-keuangan.detail.void' => 'role:pengelola,admin',
        ];

        foreach ($mutationRoutes as $routeName => $expectedRole) {
            $this->assertContains(
                $expectedRole,
                $this->middlewareFor($routeName),
                "Route {$routeName} seharusnya tetap hanya untuk pengelola/admin."
            );
        }
    }

    public function test_pengelola_can_access_account_management_routes(): void
    {
        $routes = [
            'akun-peran.index',
            'akun-peran.store',
            'akun-peran.update',
            'akun-peran.toggle-status',
            'akun-peran.ekspor',
        ];

        foreach ($routes as $routeName) {
            $this->assertContains(
                'role:admin,pengelola',
                $this->middlewareFor($routeName),
                "Route {$routeName} seharusnya dapat diakses pengelola dan admin."
            );
        }
    }

    public function test_direktur_gets_forbidden_on_operator_only_pages(): void
    {
        $direktur = $this->userWithRole('DIREKTUR');

        $this->actingAs($direktur)
            ->get('/transaksi-keuangan/tambah')
            ->assertForbidden();

        $this->actingAs($direktur)
            ->get('/transaksi-keuangan/TRX-001/koreksi')
            ->assertForbidden();

        $this->actingAs($direktur)
            ->post('/daftar-tunggakan/segel')
            ->assertForbidden();

        $this->actingAs($direktur)
            ->get('/jurnal-otomatis')
            ->assertForbidden();

        $this->actingAs($direktur)
            ->get('/daftar-akun')
            ->assertForbidden();
    }

    public function test_pemdes_gets_forbidden_on_operator_only_pages(): void
    {
        $pemdes = $this->userWithRole('PEMERINTAH_DESA');

        $this->actingAs($pemdes)
            ->get('/transaksi-keuangan/tambah')
            ->assertForbidden();

        $this->actingAs($pemdes)
            ->get('/transaksi-keuangan/TRX-001/koreksi')
            ->assertForbidden();

        $this->actingAs($pemdes)
            ->post('/daftar-tunggakan/segel')
            ->assertForbidden();

        $this->actingAs($pemdes)
            ->get('/unit-usaha')
            ->assertForbidden();

        $this->actingAs($pemdes)
            ->get('/audit-log')
            ->assertForbidden();
    }
}
