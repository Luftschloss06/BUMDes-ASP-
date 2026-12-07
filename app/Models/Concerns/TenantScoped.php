<?php

namespace App\Models\Concerns;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Membatasi query model ke BUMDes milik pengguna yang sedang login.
 *
 * Dipakai oleh model yang membaca view kompatibilitas (`bumdes_code`).
 * Model yang menulis ke tabel resmi tetap wajib menyertakan `bumdes_id`
 * secara eksplisit.
 */
trait TenantScoped
{
    protected static function bootTenantScoped(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $user = auth()->user();

            if (! $user || ! $user->bumdes_id) {
                return;
            }

            $table = $builder->getModel()->getTable();

            $builder->where($table . '.bumdes_code', Tenant::code());
        });
    }
}
