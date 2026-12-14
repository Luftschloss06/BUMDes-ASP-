<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tagihan extends Model
{
    use HasFactory;

    protected $table = 'tagihan';

    protected $primaryKey = 'tagihan_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pemakaian_id',
        'tarif_id',
        'nomor_tagihan',
        'jumlah_tagihan',
        'status',
    ];

    protected $casts = [
        'jumlah_tagihan' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function pemakaian(): BelongsTo
    {
        return $this->belongsTo(Pemakaian::class, 'pemakaian_id', 'pemakaian_id');
    }

    public function tarif(): BelongsTo
    {
        return $this->belongsTo(Tarif::class, 'tarif_id', 'tarif_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'tagihan_id', 'tagihan_id');
    }

    public function scopeBelumLunas($query)
    {
        return $query->whereIn('status', ['belum_bayar', 'menunggak']);
    }

    public function getIsLunasAttribute(): bool
    {
        return $this->status === 'lunas';
    }
}
