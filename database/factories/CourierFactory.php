<?php

namespace Database\Factories;

use App\CourierLevel;
use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+62812' . fake()->numerify('########'),
            'address' => fake()->streetAddress(),
            'level' => fake()->randomElement(CourierLevel::cases())->value,
        ];
    }
}
