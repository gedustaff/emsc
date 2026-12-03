<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Activity;
use App\Models\Indicator;
use App\Models\Metric;

class IndicatorFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Indicator::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(4),
            'activity_id' => Activity::factory(),
            'remarks' => $this->faker->word(),
            'metric_id' => Metric::factory(),
            'status' => $this->faker->boolean(),
        ];
    }
}
