<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKoreksi extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'transaksi_koreksis';

    protected $fillable = [
        'transaksi_keuangan_id',
        'audit_code',
        'void_reference',
        'action_type',
        'reason_category',
        'before_snapshot',
        'after_snapshot',
        'delta_amount',
        'correction_reason',
        'evidence_path',
        'evidence_original_name',
        'corrected_by',
        'client_ip',
    ];

    protected $casts = [
        'before_snapshot' => 'array',
        'after_snapshot' => 'array',
        'delta_amount' => 'decimal:2',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiKeuangan::class, 'transaksi_keuangan_id');
    }
}
