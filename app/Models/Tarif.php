<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tarif extends Model
{
    use HasFactory;

    protected $table = 'tarif';

    protected $primaryKey = 'tarif_id';

    public $timestamps = false;

    protected $fillable = [
        'kategori_pelanggan_id',
        'tarif_per_m3',
        'biaya_tetap',
        'berlaku_mulai',
    ];

    protected $casts = [
        'tarif_per_m3' => 'decimal:2',
        'biaya_tetap' => 'decimal:2',
        'berlaku_mulai' => 'date',
    ];

    public function kategoriPelanggan(): BelongsTo
    {
        return $this->belongsTo(KategoriPelanggan::class, 'kategori_pelanggan_id', 'kategori_pelanggan_id');
    }

    public function tagihans(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'tarif_id', 'tarif_id');
    }
}
