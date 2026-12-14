<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterPelanggan extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'master_pelanggans';

    protected $fillable = [
        'unit_usaha_id',
        'bumdes_kode',
        'unit_kode',
        'kode_pelanggan',
        'no_meteran',
        'nama_pelanggan',
        'keterangan_identitas',
        'nik',
        'inisial',
        'is_institusi_sosial',
        'no_telepon',
        'alamat_domisili',
        'rt_rw',
        'dusun_key',
        'dusun_nama',
        'meter_akhir',
        'meter_status',
        'is_sealed',
        'golongan_kode',
        'golongan_nama',
        'tarif_label',
        'status',
    ];

    protected $casts = [
        'is_institusi_sosial' => 'boolean',
        'meter_akhir' => 'decimal:2',
        'is_sealed' => 'boolean',
    ];

    /**
     * Daftar golongan tarif standar unit PAM Tirta Sejahtera.
     */
    public static function golonganOptions(): array
    {
        return [
            'RT-1' => [
                'kode' => 'rt',
                'nama' => 'Rumah Tangga A-1',
                'tarif' => 'Rp 2.500 / m³',
            ],
            'RT-2' => [
                'kode' => 'rt',
                'nama' => 'Rumah Tangga A-2',
                'tarif' => 'Rp 3.000 / m³',
            ],
            'NIAGA' => [
                'kode' => 'niaga',
                'nama' => 'Niaga Kecil / Usaha',
                'tarif' => 'Rp 3.800 / m³',
            ],
            'SOSIAL' => [
                'kode' => 'sosial',
                'nama' => 'Sosial Khusus (Ibadah)',
                'tarif' => 'Rp 1.000 / m³ (Subsidi Desa)',
            ],
        ];
    }

    /**
     * Membuat inisial 2 huruf dari nama pelanggan.
     */
    public static function makeInitials(string $nama): string
    {
        $clean = preg_replace('/^(Bpk\.|Ibu|H\.|Hj\.)\s+/i', '', trim($nama));
        $words = preg_split('/\s+/', $clean ?: $nama);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= mb_strtoupper(mb_substr($w, 0, 1));
        }
        return $initials ?: 'PL';
    }

    /**
     * Data awal pelanggan unit usaha PAM Tirta Sejahtera.
     */
    public static function defaultSeedData(): array
    {
        return [
            [
                'id' => 1,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_pelanggan' => 'CUST-TRT-001',
                'no_meteran' => 'MTR-2021-0091',
                'nama_pelanggan' => 'Bpk. Supardi',
                'keterangan_identitas' => 'Kepala Keluarga (NIK: 3304***128)',
                'inisial' => 'SP',
                'is_institusi_sosial' => false,
                'no_telepon' => '0812-4421-9908',
                'alamat_domisili' => 'RT 02 / RW 01, Dusun Krajan Barat',
                'golongan_kode' => 'rt',
                'golongan_nama' => 'Rumah Tangga A-1',
                'tarif_label' => 'Rp 2.500 / m³',
                'status' => 'aktif',
            ],
            [
                'id' => 2,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_pelanggan' => 'CUST-TRT-002',
                'no_meteran' => 'MTR-2021-0092',
                'nama_pelanggan' => 'Ibu Wulandari',
                'keterangan_identitas' => 'Keluarga Baru (NIK: 3304***991)',
                'inisial' => 'WL',
                'is_institusi_sosial' => false,
                'no_telepon' => '0857-9912-4410',
                'alamat_domisili' => 'RT 01 / RW 02, Dusun Sendang Sari',
                'golongan_kode' => 'rt',
                'golongan_nama' => 'Rumah Tangga A-1',
                'tarif_label' => 'Rp 2.500 / m³',
                'status' => 'aktif',
            ],
            [
                'id' => 3,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_pelanggan' => 'CUST-TRT-003',
                'no_meteran' => 'MTR-2022-0144',
                'nama_pelanggan' => 'Warung Makan Bu Siti',
                'keterangan_identitas' => 'Usaha Mandiri Desa',
                'inisial' => 'WS',
                'is_institusi_sosial' => false,
                'no_telepon' => '0813-8822-1002',
                'alamat_domisili' => 'Jl. Raya Pasar Desa No. 14',
                'golongan_kode' => 'niaga',
                'golongan_nama' => 'Niaga Kecil / Usaha',
                'tarif_label' => 'Rp 3.800 / m³',
                'status' => 'aktif',
            ],
            [
                'id' => 4,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_pelanggan' => 'CUST-TRT-004',
                'no_meteran' => 'MTR-2020-0010',
                'nama_pelanggan' => 'Masjid Jami Al-Hidayah',
                'keterangan_identitas' => 'Takmir: Bpk. H. Mahmudin',
                'inisial' => 'MJ',
                'is_institusi_sosial' => true,
                'no_telepon' => '0878-1200-5541',
                'alamat_domisili' => 'Dusun Krajan Timur RT 04',
                'golongan_kode' => 'sosial',
                'golongan_nama' => 'Sosial Khusus (Ibadah)',
                'tarif_label' => 'Rp 1.000 / m³ (Subsidi Desa)',
                'status' => 'aktif',
            ],
            [
                'id' => 5,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_pelanggan' => 'CUST-TRT-005',
                'no_meteran' => 'MTR-2022-0199 (Segel)',
                'nama_pelanggan' => 'Bpk. Kasno Rusli',
                'keterangan_identitas' => 'Pindah Domisili Keluar Desa',
                'inisial' => 'KR',
                'is_institusi_sosial' => false,
                'no_telepon' => '-',
                'alamat_domisili' => 'RT 03 / RW 01, Dusun Krajan',
                'golongan_kode' => 'rt',
                'golongan_nama' => 'Rumah Tangga A-1',
                'tarif_label' => 'Rp 2.500 / m³',
                'status' => 'nonaktif',
            ],
        ];
    }
}
