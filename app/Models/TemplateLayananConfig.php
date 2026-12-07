<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateLayananConfig extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'unit_usaha_id',
        'template_key',
        'is_active',
        'siklus_catat',
        'jatuh_tempo',
        'denda_keterlambatan',
        'invoice_format',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'denda_keterlambatan' => 'decimal:2',
    ];

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
