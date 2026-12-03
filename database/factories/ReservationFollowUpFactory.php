<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\ReservationFollowUp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReservationFollowUp>
 */
class ReservationFollowUpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'admin_id' => User::factory()->admin(),
            'message' => fake()->sentence(),
            'contacted_at' => now(),
        ];
    }
}
