<?php

namespace Database\Seeders;

use App\Models\SenatorialDistrict;
use Illuminate\Database\Seeder;

class SenatorialDistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SenatorialDistrict::factory()->count(5)->create();
    }
}
