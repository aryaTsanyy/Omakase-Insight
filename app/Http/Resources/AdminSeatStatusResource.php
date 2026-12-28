<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use App\Services\SeatStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// "modes" berisi label kursi untuk tiap chip dashboard, diganti di browser tanpa request baru.
class AdminSeatStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $reservation = $this['reservation'];

        $main = ['label' => $this->label($reservation), 'tone' => $this->tone($reservation)];

        return [
            'code' => $this['code'],
            'zone' => $this['zone'],
            'status' => $this['status'],
            'held_until' => $this['held_until']?->toIso8601String(),
            'reservation_code' => $reservation?->code,
            ...$main,
            'modes' => $reservation ? [
                'reservasi' => $main,
                'pembayaran' => $this->paymentMode($reservation),
                'checkin' => $this->checkInMode($reservation),
                'sesi' => $this->sessionMode($reservation),
            ] : null,
        ];
    }

    private function paymentMode(Reservation $reservation): array
    {
        return match (true) {
            $this->isHeld() => ['label' => SeatStatus::LABELS[SeatStatus::HELD], 'tone' => 'dark'],
            $reservation->service_type === Reservation::SERVICE_DAILY_CAFE => ['label' => 'Bayar di tempat', 'tone' => 'dark'],
            $reservation->payment_status === 'paid' => ['label' => Reservation::rupiah($reservation->total_amount).' · Lunas', 'tone' => 'success'],
            default => ['label' => Reservation::rupiah($reservation->remainingAmount()).' · Sisa', 'tone' => 'danger'],
        };
    }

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

    private function withName(Reservation $reservation, ?string $detail): string
    {
        return collect([$reservation->guest?->firstName(), $detail])->filter()->implode(' · ');
    }

    private function label(?Reservation $reservation): ?string
    {
        if ($reservation === null) {
            return null;
        }

        $detail = match (true) {
            $this->isHeld() => SeatStatus::LABELS[SeatStatus::HELD],
            $reservation->service_type === Reservation::SERVICE_DAILY_CAFE => null,
            default => Reservation::PAYMENT_LABELS[$reservation->payment_status] ?? null,
        };

        return $this->withName($reservation, $detail) ?: null;
    }

    // Hijau = lunas atau Daily café, merah = baru DP, gelap = ditahan.
    private function tone(?Reservation $reservation): ?string
    {
        return match (true) {
            $reservation === null => null,
            $this->isHeld() => 'dark',
            $reservation->service_type === Reservation::SERVICE_DAILY_CAFE, $reservation->payment_status === 'paid' => 'success',
            default => 'danger',
        };
    }
}
