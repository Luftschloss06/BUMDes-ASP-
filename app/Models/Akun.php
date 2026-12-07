<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Akun extends Model
{
    use HasFactory;

    protected $table = 'akun';

    protected $primaryKey = 'akun_id';

    public $timestamps = false;

    protected $fillable = [
        'bumdes_id',
        'kategori_akun_id',
        'kode_akun',
        'nama_akun',
        'akun_kas',
        'status',
    ];

    protected $casts = [
        'akun_kas' => 'boolean',
    ];

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class, 'bumdes_id', 'bumdes_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAkun::class, 'kategori_akun_id', 'kategori_akun_id');
    }

    public function jurnalDetails(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'akun_id', 'akun_id');
    }

    public function scopeKas($query)
    {
        return $query->where('akun_kas', 1);
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeForBumdes($query, int $bumdesId)
    {
        return $query->where('bumdes_id', $bumdesId);
    }
}
