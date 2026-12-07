<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterProduk extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'master_produks';

    protected $fillable = [
        'bumdes_kode',
        'unit_kode',
        'kode_produk',
        'nama_produk',
        'spesifikasi',
        'kategori_komoditas',
        'harga_satuan',
        'stok_gudang',
        'satuan',
        'status',
    ];

    protected $casts = [
        'harga_satuan' => 'integer',
        'stok_gudang' => 'integer',
    ];

    public static function defaultSeedData(): array
    {
        return [
            [
                'id' => 1,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_produk' => 'PRD-PAM-001',
                'nama_produk' => 'Pipa PVC AW 0.5 Inch (4 Meter)',
                'spesifikasi' => 'Merk Rucika Standard SNI',
                'kategori_komoditas' => 'Perpipaan & Fitting',
                'harga_satuan' => 38500,
                'stok_gudang' => 64,
                'satuan' => 'Batang',
                'status' => 'aktif',
            ],
            [
                'id' => 2,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_produk' => 'PRD-PAM-002',
                'nama_produk' => 'Water Meter Analog Kuningan 1/2"',
                'spesifikasi' => 'Segel Tera Metrologi 2024',
                'kategori_komoditas' => 'Alat Ukur / Meteran',
                'harga_satuan' => 175000,
                'stok_gudang' => 22,
                'satuan' => 'Unit',
                'status' => 'aktif',
            ],
            [
                'id' => 3,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_produk' => 'PRD-PAM-003',
                'nama_produk' => 'Stop Kran Ball Valve Kuningan 1/2"',
                'spesifikasi' => 'Heavy Duty Anti Karat',
                'kategori_komoditas' => 'Fitting & Valve',
                'harga_satuan' => 42000,
                'stok_gudang' => 40,
                'satuan' => 'Pcs',
                'status' => 'aktif',
            ],
        ];
    }
}
