<?php

namespace Database\Seeders;

use App\Models\StateConstituency;
use Illuminate\Database\Seeder;

class StateConstituencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        StateConstituency::factory()->count(5)->create();
    }
}
