<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReservationFollowUpFactory extends Factory
{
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
