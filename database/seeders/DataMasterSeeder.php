<?php

namespace Database\Seeders;

use App\Models\MasterLayanan;
use App\Models\MasterPelanggan;
use App\Models\MasterProduk;
use Illuminate\Database\Seeder;

class DataMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (MasterPelanggan::defaultSeedData() as $row) {
            unset($row['id']);
            MasterPelanggan::updateOrCreate(
                ['kode_pelanggan' => $row['kode_pelanggan']],
                $row
            );
        }

        foreach (MasterProduk::defaultSeedData() as $row) {
            unset($row['id']);
            MasterProduk::updateOrCreate(
                ['kode_produk' => $row['kode_produk']],
                $row
            );
        }

        foreach (MasterLayanan::defaultSeedData() as $row) {
            unset($row['id']);
            MasterLayanan::updateOrCreate(
                ['kode_layanan' => $row['kode_layanan']],
                $row
            );
        }
    }
}
