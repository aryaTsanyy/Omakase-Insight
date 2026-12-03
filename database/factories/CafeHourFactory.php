<?php

namespace Database\Factories;

use App\Models\CafeHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CafeHour>
 */
class CafeHourFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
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
