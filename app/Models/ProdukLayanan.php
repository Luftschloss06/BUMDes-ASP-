<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProdukLayanan extends Model
{
    use HasFactory;

    protected $table = 'produk_layanan';

    protected $primaryKey = 'produk_id';

    public $timestamps = false;

    protected $fillable = [
        'bumdes_id',
        'unit_usaha_id',
        'kode_produk',
        'nama_produk',
        'jenis',
        'satuan',
        'harga_standar',
        'status',
    ];

    protected $casts = [
        'harga_standar' => 'decimal:2',
    ];

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class, 'bumdes_id', 'bumdes_id');
    }

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class, 'unit_usaha_id', 'unit_usaha_id');
    }

    public function scopeBarang($query)
    {
        return $query->where('jenis', 'barang');
    }

    public function scopeJasa($query)
    {
        return $query->where('jenis', 'jasa');
    }
}
