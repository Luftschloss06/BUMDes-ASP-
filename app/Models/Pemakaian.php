<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pemakaian extends Model
{
    use HasFactory;

    protected $table = 'pemakaian';

    protected $primaryKey = 'pemakaian_id';

    public $timestamps = false;

    protected $fillable = [
        'pelanggan_id',
        'periode_id',
        'meter_awal',
        'meter_akhir',
        'tgl_catat',
    ];

    protected $casts = [
        'meter_awal' => 'integer',
        'meter_akhir' => 'integer',
        'tgl_catat' => 'date',
    ];

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id', 'pelanggan_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeTagihan::class, 'periode_id', 'periode_id');
    }

    public function tagihan(): HasOne
    {
        return $this->hasOne(Tagihan::class, 'pemakaian_id', 'pemakaian_id');
    }

    public function getVolumeAttribute(): int
    {
        return (int) $this->meter_akhir - (int) $this->meter_awal;
    }
}
