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
 * `modes` holds the label and tone for each dashboard mode chip (Figma 01b/01g/01h/01i): reservasi (same as
 * label/tone), pembayaran, checkin and sesi. The map switches between them in the browser without a new request.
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
            'modes' => $reservation ? [
                'reservasi' => ['label' => $this->label($reservation), 'tone' => $this->tone($reservation)],
                'pembayaran' => $this->paymentMode($reservation),
                'checkin' => $this->checkInMode($reservation),
                'sesi' => $this->sessionMode($reservation),
            ] : null,
        ];
    }

    /**
     * "B1 · Rp 125.000 · Lunas" (green), "B2 · Rp 62.500 · Sisa" (red), "T2 · Bayar di tempat" (dark).
     *
     * @return array{label: string, tone: string}
     */
    private function paymentMode(Reservation $reservation): array
    {
        return match (true) {
            $this->isHeld() => ['label' => SeatStatus::LABELS[SeatStatus::HELD], 'tone' => 'dark'],
            $reservation->service_type === Reservation::SERVICE_DAILY_CAFE => ['label' => 'Bayar di tempat', 'tone' => 'dark'],
            $reservation->payment_status === 'paid' => ['label' => $this->rupiah($reservation->total_amount).' · Lunas', 'tone' => 'success'],
            default => ['label' => $this->rupiah($reservation->remainingAmount()).' · Sisa', 'tone' => 'danger'],
        };
    }

    /**
     * "B1 · Nadia · Hadir 11:47" (green), "B2 · Bima · Belum hadir" (red for the Omakase session, dark for café).
     *
     * @return array{label: string, tone: string}
     */
    private function checkInMode(Reservation $reservation): array
    {
        return match (true) {
            $this->isHeld() => ['label' => SeatStatus::LABELS[SeatStatus::HELD], 'tone' => 'dark'],
            $reservation->attendance === 'present' => [
                'label' => $this->withName($reservation, 'Hadir'.($reservation->checked_in_at ? ' '.$reservation->checked_in_at->format('H:i') : '')),
                'tone' => 'success',
            ],
            default => [
                'label' => $this->withName($reservation, 'Belum hadir'),
                'tone' => $reservation->service_type === Reservation::SERVICE_OMAKASE ? 'danger' : 'dark',
            ],
        };
    }

    /**
     * "B1 · Nadia · 12:30": when the guest comes (red = the Omakase session, dark = café arrival time).
     *
     * @return array{label: string, tone: string}
     */
    private function sessionMode(Reservation $reservation): array
    {
        return [
            'label' => $this->withName($reservation, substr((string) $reservation->start_time, 0, 5)),
            'tone' => $reservation->service_type === Reservation::SERVICE_OMAKASE ? 'danger' : 'dark',
        ];
    }

    private function isHeld(): bool
    {
        return $this['status'] === SeatStatus::HELD;
    }

    private function withName(Reservation $reservation, string $detail): string
    {
        $name = $reservation->guest ? Str::before(trim($reservation->guest->name), ' ') : null;

        return collect([$name, $detail])->filter()->implode(' · ');
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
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
