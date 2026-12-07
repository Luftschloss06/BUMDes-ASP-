<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterLayanan extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'master_layanans';

    protected $fillable = [
        'bumdes_kode',
        'unit_kode',
        'kode_layanan',
        'nama_layanan',
        'deskripsi_tarif',
        'skema_tarif',
        'biaya_administrasi',
        'status',
    ];

    public static function defaultSeedData(): array
    {
        return [
            [
                'id' => 1,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_layanan' => 'SRV-PAM-01',
                'nama_layanan' => 'Penyaluran Air Bersih - Rumah Tangga (RT-1)',
                'deskripsi_tarif' => 'Tarif progresif setelah batas 15 m³ pertama',
                'skema_tarif' => 'Rp 2.500 / m³',
                'biaya_administrasi' => 'Beban Tetap Rp 10.000 / bln',
                'status' => 'aktif',
            ],
            [
                'id' => 2,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_layanan' => 'SRV-PAM-02',
                'nama_layanan' => 'Penyambungan Sambungan Rumah (SR) Baru',
                'deskripsi_tarif' => 'Termasuk meteran kuningan dan pipa max 8 meter',
                'skema_tarif' => 'Rp 650.000 (Paket Awal)',
                'biaya_administrasi' => 'Registrasi Rp 25.000',
                'status' => 'aktif',
            ],
            [
                'id' => 3,
                'bumdes_kode' => 'ID-5301',
                'unit_kode' => 'pam',
                'kode_layanan' => 'SRV-PAM-03',
                'nama_layanan' => 'Jasa Tera Ulang & Kalibrasi Meter Air',
                'deskripsi_tarif' => 'Pengecekan kebocoran teknis petugas BUMDes',
                'skema_tarif' => 'Rp 35.000 / Kunjungan',
                'biaya_administrasi' => 'Bebas Biaya jika Cacat Pabrik',
                'status' => 'aktif',
            ],
        ];
    }
}
