<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriPelanggan extends Model
{
    use HasFactory;

    protected $table = 'kategori_pelanggan';

    protected $primaryKey = 'kategori_pelanggan_id';

    public $timestamps = false;

    protected $fillable = [
        'unit_usaha_id',
        'nama_kategori',
        'deskripsi',
    ];

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class, 'unit_usaha_id', 'unit_usaha_id');
    }

    public function pelanggans(): HasMany
    {
        return $this->hasMany(Pelanggan::class, 'kategori_pelanggan_id', 'kategori_pelanggan_id');
    }

    public function tarifs(): HasMany
    {
        return $this->hasMany(Tarif::class, 'kategori_pelanggan_id', 'kategori_pelanggan_id');
    }
}
