<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class GuestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('628##########'),
            'email' => fake()->optional()->safeEmail(),
            'background' => fake()->optional()->jobTitle(),
            'preferences' => fake()->randomElements(['Fruity', 'Nutty', 'Chocolatey', 'Floral', 'Manual brew', 'Espresso'], 2),
            'notes' => null,
        ];
    }
}
