<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BumdesProfile extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'bumdes_profiles';

    protected $fillable = [
        'kode_bumdes',
        'nama_bumdes',
        'tagline',
        'direktur_utama',
        'nama_desa',
        'kecamatan',
        'kabupaten',
        'alamat',
        'kontak',
        'email',
        'logo_path',
        'nomor_perdes',
        'tahun_berdiri',
        'jumlah_unit_usaha',
        'skor_kepatuhan',
        'nomor_ahu',
        'nib',
        'kbli',
        'status_badan_hukum',
        'nama_pengelola',
        'username_pengelola',
        'jabatan_pengelola',
        'updated_by',
    ];

    protected $casts = [
        'tahun_berdiri' => 'integer',
        'jumlah_unit_usaha' => 'integer',
        'skor_kepatuhan' => 'decimal:1',
    ];

    /**
     * URL Logo BUMDes (menggunakan file storage jika ada, atau fallback default).
     */
    public function getLogoUrlAttribute(): string
    {
        if ($this->logo_path && Storage::disk('public')->exists($this->logo_path)) {
            return Storage::url($this->logo_path);
        }

        return 'https://lh3.googleusercontent.com/aida-public/AB6AXuBXV3tZmOikd4wFdOUlpIVrzP6Gs6NNDmS5e0F0NMeTwHA8cHvtOYhMXgkak98diKWA_bDAPhl4jYulPKk3-pNT8fnJO7w7wAMbC0wxRxrFnDkPJ0qdjsAQ3SHHSsC5OMh4tloeM-Ck76qYxkPnq6LVfFlOLIqZYE7eIfX2YMoiuAhAVeaSE6ig7zPwNjXv2tZken6EbOHxIVw-1R5vuvVVYHlrYHi2lgIWIAawWBOU';
    }

    /**
     * Format ringkas Kecamatan & Kabupaten untuk tampilan kartu identitas.
     */
    public function getWilayahSingkatAttribute(): string
    {
        $kec = preg_replace('/^Kecamatan\s+/i', 'Kec. ', $this->kecamatan);
        $kab = preg_replace('/^Kabupaten\s+/i', 'Kab. ', $this->kabupaten);

        return "{$kec}, {$kab}";
    }

    /**
     * Data default apabila tabel database belum dimigrasi / masih kosong.
     */
    public static function defaultAttributes(): array
    {
        return [
            'kode_bumdes' => 'ID-5301',
            'nama_bumdes' => 'BUMDes Tirta Mandiri Sejahtera',
            'tagline' => 'Badan Usaha Pengelola Tirta Bersih & Agrowisata Mandiri',
            'direktur_utama' => 'Drs. H. Mulyadi Pratama',
            'nama_desa' => 'Desa Sukamaju',
            'kecamatan' => 'Kecamatan Ciawi',
            'kabupaten' => 'Kabupaten Bogor',
            'alamat' => 'Jl. Raya Tirta No. 12, Kompleks Balai Desa Sukamaju, RT 02 / RW 04, Kodepos 16720',
            'kontak' => '0812-3456-7890 / (0251) 824-9912',
            'email' => 'sekretariat@tirtamandiri.desa.id',
            'logo_path' => null,
            'nomor_perdes' => 'SK Perdes No. 04/2021',
            'tahun_berdiri' => 2021,
            'jumlah_unit_usaha' => 4,
            'skor_kepatuhan' => 98.4,
            'nomor_ahu' => 'AHU-00129.AH.01.2021',
            'nib' => '9120003418291',
            'kbli' => 'KBLI 36001 (Air Bersih)',
            'status_badan_hukum' => 'Aktif Beroperasi Penuh',
            'nama_pengelola' => 'Bambang Sudirman, S.Kom',
            'username_pengelola' => '@bambang.pengelola',
            'jabatan_pengelola' => 'Administrator',
            'updated_by' => 'Pengelola BUMDes',
        ];
    }
}
