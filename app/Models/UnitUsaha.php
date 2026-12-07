<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class UnitUsaha extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'unit_usahas';

    protected $fillable = [
        'bumdes_kode',
        'kode_unit',
        'nama_unit',
        'nama_singkat',
        'kategori',
        'keterangan_singkat',
        'deskripsi_operasional',
        'penanggung_jawab',
        'jabatan_pj',
        'ikon',
        'warna_ikon',
        'status',
        'status_aktif',
        'use_subscription_template',
        'pasang_struktur_meteran',
        'tanggal_dibuat',
    ];

    protected $casts = [
        'tanggal_dibuat' => 'date',
        'use_subscription_template' => 'boolean',
        'pasang_struktur_meteran' => 'boolean',
        'status_aktif' => 'boolean',
    ];

    public function transaksis(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class);
    }

    /**
     * Mengecek apakah unit usaha berstatus aktif.
     */
    public function getIsAktifAttribute(): bool
    {
        return $this->status === 'aktif';
    }

    /**
     * Format tanggal Indonesia singkat (contoh: 12 Jan 2023).
     */
    public function getTanggalDibuatFormattedAttribute(): string
    {
        if (!$this->tanggal_dibuat) {
            return '-';
        }

        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $date = $this->tanggal_dibuat instanceof Carbon
            ? $this->tanggal_dibuat
            : Carbon::parse($this->tanggal_dibuat);

        return $date->format('d') . ' ' . $bulanIndo[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    /**
     * Menentukan ikon Material Symbols otomatis berdasarkan kategori usaha.
     */
    public static function resolveIconByCategory(string $kategori): string
    {
        return match ($kategori) {
            'Air Bersih' => 'water_voc',
            'Perdagangan' => 'storefront',
            'Pariwisata' => 'forest',
            'Penyewaan' => 'agriculture',
            'Pertanian' => 'warehouse',
            default => 'store',
        };
    }

    /**
     * Membuat kode unit otomatis (contoh: UNT-TRT-06).
     */
    public static function generateKodeUnit(string $kategori, int $sequence): string
    {
        $prefixMap = [
            'Air Bersih' => 'TRT',
            'Perdagangan' => 'SBK',
            'Pariwisata' => 'WIS',
            'Penyewaan' => 'ALS',
            'Pertanian' => 'LMB',
            'Lainnya' => 'JSA',
        ];

        $prefix = $prefixMap[$kategori] ?? 'UNT';
        $num = str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);

        return "UNT-{$prefix}-{$num}";
    }

    /**
     * Data awal unit usaha BUMDes Tirta Mandiri (UC06).
     */
    public static function defaultSeedData(): array
    {
        return [
            [
                'id' => 1,
                'bumdes_kode' => 'ID-5301',
                'kode_unit' => 'UNT-TRT-01',
                'nama_unit' => 'PAM Tirta Sejahtera',
                'kategori' => 'Air Bersih',
                'keterangan_singkat' => '420 Pelanggan',
                'penanggung_jawab' => 'Suryono Wicaksono',
                'jabatan_pj' => 'Kasi Distribusi',
                'ikon' => 'water_voc',
                'status' => 'aktif',
                'tanggal_dibuat' => '2023-01-12',
            ],
            [
                'id' => 2,
                'bumdes_kode' => 'ID-5301',
                'kode_unit' => 'UNT-SBK-02',
                'nama_unit' => 'Toko Sembako Berkah Desa',
                'kategori' => 'Perdagangan',
                'keterangan_singkat' => 'Grosir & Retail',
                'penanggung_jawab' => 'Siti Aminah',
                'jabatan_pj' => 'Koordinator Niaga',
                'ikon' => 'storefront',
                'status' => 'aktif',
                'tanggal_dibuat' => '2023-05-04',
            ],
            [
                'id' => 3,
                'bumdes_kode' => 'ID-5301',
                'kode_unit' => 'UNT-WIS-03',
                'nama_unit' => 'Ekowisata Sendang Geulis',
                'kategori' => 'Pariwisata',
                'keterangan_singkat' => 'Destinasi Wisata Air',
                'penanggung_jawab' => 'Bambang S.',
                'jabatan_pj' => 'Manajer Operasional',
                'ikon' => 'forest',
                'status' => 'aktif',
                'tanggal_dibuat' => '2023-08-18',
            ],
            [
                'id' => 4,
                'bumdes_kode' => 'ID-5301',
                'kode_unit' => 'UNT-ALS-04',
                'nama_unit' => 'Sewa Traktor & Alsintan',
                'kategori' => 'Penyewaan',
                'keterangan_singkat' => '8 Unit Mesin',
                'penanggung_jawab' => 'Darmawan',
                'jabatan_pj' => 'Kepala Bengkel & Logistik',
                'ikon' => 'agriculture',
                'status' => 'aktif',
                'tanggal_dibuat' => '2024-02-10',
            ],
            [
                'id' => 5,
                'bumdes_kode' => 'ID-5301',
                'kode_unit' => 'UNT-LMB-05',
                'nama_unit' => 'Lumbung Padi Bersama',
                'kategori' => 'Pertanian',
                'keterangan_singkat' => 'Evaluasi Panen',
                'penanggung_jawab' => 'Hadi Prayitno',
                'jabatan_pj' => 'Koordinator Lapangan',
                'ikon' => 'warehouse',
                'status' => 'nonaktif',
                'tanggal_dibuat' => '2024-11-15',
            ],
        ];
    }
}
