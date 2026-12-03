<?php

namespace Database\Seeders;

use App\Models\FederalConstituency;
use Illuminate\Database\Seeder;

class FederalConstituencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FederalConstituency::factory()->count(5)->create();
    }
}
