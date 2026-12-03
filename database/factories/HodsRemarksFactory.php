<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Activity;
use App\Models\HodsRemarks;
use App\Models\State;
use App\Models\User;

class HodsRemarksFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = HodsRemarks::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'state_id' => State::factory(),
            'activity_id' => Activity::factory(),
            'user_id' => User::factory(),
            'remarks' => $this->faker->text(),
        ];
    }
}
