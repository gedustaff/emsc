<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Iactivity;
use App\Models\Ikpi;
use App\Models\Indicator;

class IkpiFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Ikpi::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'iactivity_id' => Iactivity::factory(),
            'indicator_id' => Indicator::factory(),
            'score' => $this->faker->regexify('[A-Za-z0-9]{500}'),
        ];
    }
}
