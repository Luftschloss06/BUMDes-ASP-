<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriAkun extends Model
{
    use HasFactory;

    protected $table = 'kategori_akun';

    protected $primaryKey = 'kategori_akun_id';

    public $timestamps = false;

    protected $fillable = [
        'nama_kategori',
        'saldo_normal',
    ];

    public function akuns(): HasMany
    {
        return $this->hasMany(Akun::class, 'kategori_akun_id', 'kategori_akun_id');
    }
}
