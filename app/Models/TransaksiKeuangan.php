<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiKeuangan extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'nomor_transaksi',
        'nomor_jurnal',
        'nomor_kuitansi',
        'tanggal_transaksi',
        'unit_usaha_id',
        'akun_keuangan_id',
        'jenis_arus', // 'in' atau 'out'
        'metode_pembayaran',
        'pelanggan_nama',
        'pelanggan_kode',
        'uraian',
        'nominal',
        'lampiran_nama',
        'lampiran_keterangan',
        'lampiran_validasi',
        'lampiran_path',
        'pencatat_nama',
        'pencatat_jabatan',
        'pencatat_kode',
        'pencatat_lokasi',
        'badan_usaha',
        'status', // 'success' atau 'voided'
        'alasan_pembatalan',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'void_reference',
        'void_reason',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'datetime',
        'dibatalkan_pada' => 'datetime',
        'nominal' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'nomor_transaksi';
    }

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class);
    }

    public function akunKeuangan(): BelongsTo
    {
        return $this->belongsTo(AkunKeuangan::class);
    }

    public function jurnals(): HasMany
    {
        return $this->hasMany(TransaksiJurnal::class)->orderBy('urutan');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(TransaksiAuditLog::class)->orderBy('waktu_kejadian')->orderBy('id');
    }

    public function koreksis(): HasMany
    {
        return $this->hasMany(TransaksiKoreksi::class)->latest();
    }

    public function getNominalRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->nominal, 0, ',', '.');
    }

    public function getTotalDebitAttribute(): float
    {
        return (float) $this->jurnals->sum('debit');
    }

    public function getTotalKreditAttribute(): float
    {
        return (float) $this->jurnals->sum('kredit');
    }

    public function getIsSeimbangAttribute(): bool
    {
        return abs($this->total_debit - $this->total_kredit) < 0.01;
    }
}
