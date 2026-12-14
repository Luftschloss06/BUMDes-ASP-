<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DaftarAkun extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'daftar_akuns';

    protected $fillable = [
        'bumdes_code',
        'category',
        'code',
        'name',
        'sub_category',
        'normal_balance',
        'journal_usage_count',
        'status',
        'is_system_locked',
        'is_kemendesa_compliant',
        'description',
        'sort_order',
    ];

    protected $casts = [
        'journal_usage_count' => 'integer',
        'is_system_locked' => 'boolean',
        'is_kemendesa_compliant' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Scope isolasi multi-tenant berdasarkan kode BUMDes.
     */
    public function scopeForTenant(Builder $query, string $bumdesCode = 'TMS-5301-PROV'): Builder
    {
        return $query->where('bumdes_code', $bumdesCode);
    }

    /**
     * Mapping kategori default sesuai standar SAK-ETAP Kemendesa.
     */
    public static function defaultSubCategory(string $category): string
    {
        return match ($category) {
            '1' => 'Aset Lancar',
            '2' => 'Liabilitas Jangka Pendek',
            '3' => 'Ekuitas / Modal',
            '4' => 'Pendapatan Usaha',
            '5' => 'Beban Operasional',
            default => 'Akun Umum',
        };
    }

    /**
     * Class warna badge kategori akun sesuai desain UI.
     */
    public function getCategoryBadgeClassesAttribute(): string
    {
        if ($this->status === 'NONAKTIF') {
            return 'bg-surface-container text-outline';
        }

        return match ($this->category) {
            '1' => 'bg-secondary-container/40 text-on-secondary-container',
            '2' => 'bg-tertiary-fixed text-on-tertiary-fixed',
            '3' => 'bg-surface-container text-on-surface',
            '4' => 'bg-primary-fixed text-on-primary-fixed',
            '5' => 'bg-surface-container text-on-surface',
            default => 'bg-surface-container text-on-surface',
        };
    }
}
