<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CafeHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'day_of_week' => fake()->unique()->numberBetween(1, 7),
            'open_time' => '08:00:00',
            'close_time' => '19:00:00',
            'is_closed' => false,
        ];
    }
}
