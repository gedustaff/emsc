<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Activity;
use App\Models\Election;
use App\Models\IactivityTmp;
use App\Models\User;
use App\Models\Zone;

class IactivityTmpFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = IactivityTmp::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'election_id' => Election::factory(),
            'zone_id' => Zone::factory(),
            'activity_id' => Activity::factory(),
            'user_id' => User::factory(),
            'remarks' => $this->faker->text(),
        ];
    }
}
