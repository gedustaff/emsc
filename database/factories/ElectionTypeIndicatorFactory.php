<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\ElectionType;
use App\Models\ElectionTypeIndicator;
use App\Models\Indicator;

class ElectionTypeIndicatorFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ElectionTypeIndicator::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'election_type_id' => ElectionType::factory(),
            'indicator_id' => Indicator::factory(),
            'status' => $this->faker->boolean(),
        ];
    }
}
