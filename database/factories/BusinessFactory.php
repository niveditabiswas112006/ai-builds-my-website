<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'city' => fake()->city(),
            'full_address' => fake()->streetAddress(),
            'category' => 'Restaurant',
            'description' => fake()->sentence(12),
            'status' => 'draft',
        ];
    }
}
