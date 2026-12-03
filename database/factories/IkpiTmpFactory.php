<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\IactivityTmp;
use App\Models\IkpiTmp;
use App\Models\Indicator;

class IkpiTmpFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = IkpiTmp::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'iactivity_tmp_id' => IactivityTmp::factory(),
            'indicator_id' => Indicator::factory(),
            'score' => $this->faker->regexify('[A-Za-z0-9]{500}'),
        ];
    }
}
