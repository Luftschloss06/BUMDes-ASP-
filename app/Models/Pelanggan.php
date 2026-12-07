<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    use HasFactory;

    protected $table = 'pelanggan';

    protected $primaryKey = 'pelanggan_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'bumdes_id',
        'unit_usaha_id',
        'kategori_pelanggan_id',
        'kode_pelanggan',
        'nama_pelanggan',
        'alamat',
        'no_telepon',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class, 'bumdes_id', 'bumdes_id');
    }

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class, 'unit_usaha_id', 'unit_usaha_id');
    }

    public function kategoriPelanggan(): BelongsTo
    {
        return $this->belongsTo(KategoriPelanggan::class, 'kategori_pelanggan_id', 'kategori_pelanggan_id');
    }

    public function pemakaians(): HasMany
    {
        return $this->hasMany(Pemakaian::class, 'pelanggan_id', 'pelanggan_id');
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'pelanggan_id', 'pelanggan_id');
    }

    public function scopeForBumdes($query, int $bumdesId)
    {
        return $query->where('bumdes_id', $bumdesId);
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}
