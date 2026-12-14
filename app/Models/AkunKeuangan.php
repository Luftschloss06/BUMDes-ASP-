<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AkunKeuangan extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'kode_akun',
        'nama_akun',
        'nama_akun_jurnal',
        'kategori_akun',
        'jenis_arus', // 'in' atau 'out'
    ];

    public function transaksis(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class);
    }

    public function getLabelLengkapAttribute(): string
    {
        return "{$this->kode_akun} {$this->nama_akun}";
    }
}
