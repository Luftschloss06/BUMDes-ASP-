<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurnal extends Model
{
    use HasFactory;

    protected $table = 'jurnal';

    protected $primaryKey = 'jurnal_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'bumdes_id',
        'transaksi_id',
        'nomor_jurnal',
        'tanggal',
        'jenis_jurnal',
        'jurnal_asal_id',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'created_at' => 'datetime',
    ];

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class, 'bumdes_id', 'bumdes_id');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id', 'transaksi_id');
    }

    public function jurnalAsal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_asal_id', 'jurnal_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'jurnal_id', 'jurnal_id');
    }
}
