<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanLayanan extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'unit_usaha_id',
        'master_pelanggan_id',
        'periode',
        'nomor_invoice',
        'meter_awal',
        'meter_akhir',
        'volume',
        'blok1_total',
        'blok2_total',
        'beban_tetap',
        'denda',
        'total',
        'jatuh_tempo',
        'status',
        'created_by',
        'transaksi_keuangan_id',
        'posted_at',
        'paid_at',
        'payment_method',
        'payment_account',
        'payment_note',
        'paid_amount',
    ];

    protected $casts = [
        'meter_awal' => 'decimal:2',
        'meter_akhir' => 'decimal:2',
        'volume' => 'decimal:2',
        'blok1_total' => 'decimal:2',
        'blok2_total' => 'decimal:2',
        'beban_tetap' => 'decimal:2',
        'denda' => 'decimal:2',
        'total' => 'decimal:2',
        'jatuh_tempo' => 'date',
        'posted_at' => 'datetime',
        'paid_at' => 'datetime',
        'paid_amount' => 'decimal:2',
    ];

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class);
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(MasterPelanggan::class, 'master_pelanggan_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiKeuangan::class, 'transaksi_keuangan_id');
    }
}
