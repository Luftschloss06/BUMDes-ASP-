<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiAuditLog extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'transaksi_keuangan_id',
        'aksi', // 'CREATED', 'PRINTED', 'RECONCILED', 'UPDATED', 'VOIDED'
        'judul',
        'ikon',
        'warna_badge',
        'aktor_nama',
        'aktor_kode',
        'aktor_peran',
        'catatan',
        'status_label',
        'waktu_kejadian',
        'data_lama',
        'data_baru',
    ];

    protected $casts = [
        'waktu_kejadian' => 'datetime',
        'data_lama' => 'array',
        'data_baru' => 'array',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiKeuangan::class, 'transaksi_keuangan_id');
    }
}
