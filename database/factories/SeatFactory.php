<?php

namespace Database\Factories;

use App\Models\Seat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Seat>
 */
class SeatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('T#'),
            'zone' => Seat::ZONE_TABLE,
            'sort_order' => fake()->numberBetween(1, 8),
        ];
    }

    /**
     * A bar seat used by Omakase sessions.
     */
    public function bar(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => fake()->unique()->bothify('B#'),
            'zone' => Seat::ZONE_BAR,
        ]);
    }
}
