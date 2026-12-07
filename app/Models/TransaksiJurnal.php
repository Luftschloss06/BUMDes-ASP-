<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiJurnal extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'transaksi_keuangan_id',
        'urutan',
        'posisi', // 'debit' atau 'kredit'
        'kode_akun',
        'nama_akun',
        'sub_keterangan',
        'debit',
        'kredit',
    ];

    protected $casts = [
        'debit' => 'decimal:2',
        'kredit' => 'decimal:2',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiKeuangan::class, 'transaksi_keuangan_id');
    }
}
