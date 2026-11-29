<?php

namespace Database\Seeders;

use App\Models\BumdesProfile;
use Illuminate\Database\Seeder;

class BumdesProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        BumdesProfile::updateOrCreate(
            ['kode_bumdes' => 'ID-5301'],
            BumdesProfile::defaultAttributes()
        );
    }
}
