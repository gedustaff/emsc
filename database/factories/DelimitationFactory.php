<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Delimitation;
use App\Models\Lga;
use App\Models\State;

class DelimitationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Delimitation::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'state' => $this->faker->word(),
            'state_id' => State::factory(),
            'lga' => $this->faker->word(),
            'lga_id' => Lga::factory(),
            'reg_area_name' => $this->faker->word(),
            'poll_unit_name' => $this->faker->regexify('[A-Za-z0-9]{500}'),
            'delimitation_code' => $this->faker->word(),
            'voters' => $this->faker->randomNumber(),
            'in_idp_camp' => $this->faker->boolean(),
            'in_difficult_terrain' => $this->faker->boolean(),
        ];
    }
}
