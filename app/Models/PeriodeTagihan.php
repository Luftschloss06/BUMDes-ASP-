<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeTagihan extends Model
{
    use HasFactory;

    protected $table = 'periode_tagihan';

    protected $primaryKey = 'periode_id';

    public $timestamps = false;

    protected $fillable = [
        'unit_usaha_id',
        'tahun',
        'bulan',
        'tgl_jatuh_tempo',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'tgl_jatuh_tempo' => 'date',
    ];

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class, 'unit_usaha_id', 'unit_usaha_id');
    }

    public function pemakaians(): HasMany
    {
        return $this->hasMany(Pemakaian::class, 'periode_id', 'periode_id');
    }

    public function getKodePeriodeAttribute(): string
    {
        return sprintf('%04d-%02d', (int) $this->tahun, (int) $this->bulan);
    }

    public function getLabelPeriodeAttribute(): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($bulan[(int) $this->bulan] ?? $this->bulan) . ' ' . $this->tahun;
    }
}
