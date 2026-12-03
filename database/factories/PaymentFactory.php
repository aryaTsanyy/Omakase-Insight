<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'type' => 'dp',
            'method' => 'qris_simulated',
            'amount' => Reservation::OMAKASE_SEAT_PRICE / 2,
            'status' => 'success',
            'reference' => null,
            'paid_at' => now(),
        ];
    }
}
