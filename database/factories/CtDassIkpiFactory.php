<?php

namespace Database\Factories;

use App\Models\Election;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Activity;
use App\Models\CtDassIkpi;
use App\Models\Indicator;
use App\Models\RaCode;

class CtDassIkpiFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CtDassIkpi::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'election_id' => Election::factory(),
            'activity_id' => Activity::factory(),
            'indicator_id' => Indicator::factory(),
            'ct_dass_def' => $this->faker->word(),
            'ra_code' => RaCode::factory(),
            'score' => $this->faker->regexify('[A-Za-z0-9]{500}'),
        ];
    }
}
