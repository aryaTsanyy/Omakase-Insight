<?php

namespace Database\Factories;

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guest_id' => Guest::factory(),
            'service_type' => Reservation::SERVICE_DAILY_CAFE,
            'omakase_session_id' => null,
            'date' => fake()->dateTimeBetween('now', '+2 weeks')->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 2,
            'guest_count' => 1,
            'notes' => null,
            'agreed_rules_at' => now(),
            'status' => Reservation::STATUS_CONFIRMED,
            'hold_expires_at' => null,
            'payment_status' => 'pay_at_venue',
            'total_amount' => 0,
            'dp_amount' => 0,
            'attendance' => 'pending',
        ];
    }

    /**
     * An Omakase reservation on a session, held for 10 minutes and waiting for the DP.
     */
    public function omakase(?OmakaseSession $session = null): static
    {
        return $this->state(function (array $attributes) use ($session) {
            $session ??= OmakaseSession::factory()->create();
            $start = $session->date->copy()->setTimeFromTimeString($session->start_time);

            return [
                'service_type' => Reservation::SERVICE_OMAKASE,
                'omakase_session_id' => $session->id,
                'date' => $session->date->toDateString(),
                'start_time' => $start->format('H:i:s'),
                'end_time' => $start->copy()->addMinutes($session->duration_minutes)->format('H:i:s'),
                'duration_hours' => null,
                'status' => Reservation::STATUS_HOLD,
                'hold_expires_at' => now()->addMinutes(Reservation::HOLD_MINUTES),
                'payment_status' => 'unpaid',
                'total_amount' => Reservation::OMAKASE_SEAT_PRICE,
                'dp_amount' => Reservation::OMAKASE_SEAT_PRICE / 2,
            ];
        });
    }

    /**
     * A hold whose 10 minutes already passed.
     */
    public function expiredHold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::STATUS_HOLD,
            'hold_expires_at' => now()->subMinute(),
        ]);
    }

    /**
     * A reservation the guest attended (needed to write a review).
     */
    public function present(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::STATUS_CONFIRMED,
            'attendance' => 'present',
            'checked_in_at' => now(),
        ]);
    }
}
