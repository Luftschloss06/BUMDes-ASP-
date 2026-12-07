<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisUsaha extends Model
{
    use HasFactory;

    protected $table = 'jenis_usaha';

    protected $primaryKey = 'jenis_usaha_id';

    public $timestamps = false;

    protected $fillable = [
        'nama_jenis',
        'deskripsi',
    ];

    public function unitUsahas(): HasMany
    {
        return $this->hasMany(UnitUsaha::class, 'jenis_usaha_id', 'jenis_usaha_id');
    }
}
