<?php

namespace Database\Seeders;

use App\Models\UnitUsaha;
use Illuminate\Database\Seeder;

class UnitUsahaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (UnitUsaha::defaultSeedData() as $row) {
            unset($row['id']);
            UnitUsaha::updateOrCreate(
                ['kode_unit' => $row['kode_unit']],
                $row
            );
        }
    }
}
