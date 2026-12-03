<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Lga;
use App\Models\PuStat;
use App\Models\State;

class PuStatFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PuStat::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'state' => $this->faker->word(),
            'state_id' => State::factory(),
            'lga_id' => Lga::factory(),
            'geozone' => $this->faker->word(),
            'avg_pop_2022' => $this->faker->randomFloat(0, 0, 9999999999.),
            'ras' => $this->faker->randomNumber(),
            'pus' => $this->faker->randomNumber(),
            'delimitation' => $this->faker->randomNumber(),
            'voters' => $this->faker->randomNumber(),
        ];
    }
}
