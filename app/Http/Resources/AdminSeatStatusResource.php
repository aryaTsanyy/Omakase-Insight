<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use App\Services\SeatStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * One seat in the admin seat status (Room Map 3D on the dashboard). Adds what the Figma room map shows on a seat:
 * "B1 · Nadia · Lunas" with a coloured dot (label + tone), and the reservation code for later links.
 */
class AdminSeatStatusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Reservation|null $reservation */
        $reservation = $this['reservation'];

        return [
            'code' => $this['code'],
            'zone' => $this['zone'],
            'status' => $this['status'],
            'held_until' => $this['held_until']?->toIso8601String(),
            'reservation_code' => $reservation?->code,
            'label' => $this->label($reservation),
            'tone' => $this->tone($reservation),
        ];
    }

    /**
     * First name and payment for an Omakase seat ("Nadia · Lunas"), first name only for Daily café, "Ditahan" for a hold.
     */
    private function label(?Reservation $reservation): ?string
    {
        if ($reservation === null) {
            return null;
        }

        $name = $reservation->guest ? Str::before(trim($reservation->guest->name), ' ') : null;

        $detail = match (true) {
            $this['status'] === SeatStatus::HELD => SeatStatus::LABELS[SeatStatus::HELD],
            $reservation->service_type === Reservation::SERVICE_DAILY_CAFE => null,
            default => Reservation::PAYMENT_LABELS[$reservation->payment_status] ?? null,
        };

        return collect([$name, $detail])->filter()->implode(' · ') ?: null;
    }

    /**
     * Dot colour: green = paid or Daily café, red = DP only (not settled yet), dark = hold.
     */
    private function tone(?Reservation $reservation): ?string
    {
        return match (true) {
            $reservation === null => null,
            $this['status'] === SeatStatus::HELD => 'dark',
            $reservation->service_type === Reservation::SERVICE_DAILY_CAFE, $reservation->payment_status === 'paid' => 'success',
            default => 'danger',
        };
    }
}
