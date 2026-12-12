<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bumdes extends Model
{
    use HasFactory;

    protected $table = 'bumdes';

    protected $primaryKey = 'bumdes_id';

    public $timestamps = false;

    protected $fillable = [
        'kode_bumdes',
        'nama_bumdes',
        'desa',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'no_telepon',
        'status',
        'tgl_daftar',
    ];

    protected $casts = [
        'tgl_daftar' => 'date',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(UnitUsaha::class, 'bumdes_id');
    }

    public function penggunas(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'bumdes_id', 'bumdes_id');
    }

    public function getNamaDesaAttribute(): string
    {
        return (string) $this->desa;
    }

    public function getWilayahAttribute(): string
    {
        return trim($this->desa . ', ' . $this->kabupaten, ', ');
    }
}
