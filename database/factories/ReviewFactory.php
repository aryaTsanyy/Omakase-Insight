<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory()->present(),
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(3, 5),
            'body' => fake()->paragraph(),
            'show_first_name' => true,
            'status' => 'pending',
            'approved_at' => null,
            'reply' => null,
            'replied_at' => null,
        ];
    }

    /**
     * A review approved by the admin, visible on the website.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }
}
