<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksi';

    protected $primaryKey = 'transaksi_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'bumdes_id',
        'unit_usaha_id',
        'nomor_transaksi',
        'tanggal',
        'jenis',
        'akun_id',
        'akun_kas_id',
        'pelanggan_id',
        'produk_id',
        'jumlah',
        'keterangan',
        'status',
        'alasan_pembatalan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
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

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id', 'akun_id');
    }

    public function akunKas(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_kas_id', 'akun_id');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id', 'pelanggan_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(ProdukLayanan::class, 'produk_id', 'produk_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'pengguna_id');
    }

    public function jurnals(): HasMany
    {
        return $this->hasMany(Jurnal::class, 'transaksi_id', 'transaksi_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'transaksi_id', 'transaksi_id');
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
