<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peran extends Model
{
    use HasFactory;

    protected $table = 'peran';

    protected $primaryKey = 'peran_id';

    public $timestamps = false;

    protected $fillable = [
        'kode_peran',
        'nama_peran',
        'deskripsi',
    ];

    public function penggunas(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'peran_id');
    }

    public function getSlugAttribute(): string
    {
        return match ($this->kode_peran) {
            'ADMIN_PLATFORM' => 'admin',
            'PENGELOLA' => 'pengelola',
            'DIREKTUR' => 'direktur',
            'PEMERINTAH_DESA' => 'pemdes',
            default => strtolower((string) $this->kode_peran),
        };
    }
}
