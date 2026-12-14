<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PenggunaSeeder::class,
            BumdesProfileSeeder::class,
            UnitUsahaSeeder::class,
            TransaksiKeuanganSeeder::class,
            DataMasterSeeder::class,
            TransaksiDetailSeeder::class,
        ]);
    }
}
