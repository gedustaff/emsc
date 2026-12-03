<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\UserPersonalBio;

class UserPersonalBioFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = UserPersonalBio::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'firstname' => $this->faker->firstName(),
            'lastname' => $this->faker->lastName(),
            'email' => $this->faker->safeEmail(),
            'whatsapp_no' => $this->faker->word(),
            'phone' => $this->faker->phoneNumber(),
            'dob' => $this->faker->date(),
            'address' => $this->faker->word(),
            'photo' => $this->faker->word(),
        ];
    }
}
