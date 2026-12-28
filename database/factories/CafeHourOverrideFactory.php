<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CafeHourOverrideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('now', '+4 weeks')->format('Y-m-d'),
            'open_time' => '10:00:00',
            'close_time' => '14:00:00',
            'is_closed' => false,
            'preset' => 'Siang',
        ];
    }
}
