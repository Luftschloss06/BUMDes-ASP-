<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterData extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $table = 'master_data';

    protected $fillable = [
        'bumdes_code',
        'unit_usaha_id',
        'category',
        'code',
        'name',
        'description',
        'phone',
        'tarif_group',
        'meter_number',
        'address',
        'price',
        'unit',
        'min_stock',
        'service_fee',
        'admin_fee',
        'billing_cycle',
        'status',
        'is_draft',
        'extra_metadata',
        'created_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'min_stock' => 'integer',
        'is_draft' => 'boolean',
        'extra_metadata' => 'array',
    ];

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class, 'unit_usaha_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('is_draft', false);
    }

    public function scopeByUnit(Builder $query, int $unitUsahaId): Builder
    {
        return $query->where('unit_usaha_id', $unitUsahaId);
    }

    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public static function generateUniqueCode(string $category, ?int $unitUsahaId = null): string
    {
        $prefix = match ($category) {
            'produk' => 'PROD-TRT-',
            'layanan' => 'SRV-TRT-',
            default => 'CUST-TRT-',
        };

        do {
            $suffix = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $candidate = $prefix . $suffix;

            $exists = static::withTrashed()
                ->when($unitUsahaId, fn ($q) => $q->where('unit_usaha_id', $unitUsahaId))
                ->where('code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }
}
