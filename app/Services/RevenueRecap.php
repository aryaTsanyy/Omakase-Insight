<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Omzet hanya dari Omakase. Daily café dibayar di tempat, jadi dihitung terpisah.
class RevenueRecap
{
    // Sampai 14 hari grafik per hari, lebih dari itu per minggu.
    public const DAILY_UP_TO_DAYS = 14;

    public function build(Carbon $from, Carbon $to): array
    {
        $reservations = Reservation::query()
            ->with('omakaseSession')
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString().' 23:59:59'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $omakase = $reservations->where('service_type', Reservation::SERVICE_OMAKASE);
        $cafe = $reservations->where('service_type', Reservation::SERVICE_DAILY_CAFE);
        $paid = $omakase->where('payment_status', 'paid');
        $unpaid = $omakase->where('payment_status', '!=', 'paid');

        return [
            'totals' => [
                'dp' => (int) $omakase->sum('dp_amount'),
                'dp_guests' => (int) $omakase->sum('guest_count'),
                'settled' => $this->remaining($paid),
                'settled_guests' => (int) $paid->sum('guest_count'),
                'unpaid' => $this->remaining($unpaid),
                'unpaid_guests' => (int) $unpaid->sum('guest_count'),
                'potential' => (int) $omakase->sum('total_amount'),
                'seats' => (int) $omakase->sum('guest_count'),
            ],
            'buckets' => $this->buckets($omakase, $from, $to),
            'sessions' => $omakase
                ->groupBy(fn (Reservation $reservation): string => $reservation->date->toDateString().' '.$reservation->start_time)
                ->map(fn (Collection $group, string $key): array => [
                    'starts_at' => Carbon::parse($key),
                    'seats' => (int) $group->sum('guest_count'),
                    'present' => (int) $group->where('attendance', 'present')->sum('guest_count'),
                    'reservations' => $group->count(),
                    'total' => (int) $group->sum('total_amount'),
                    'unpaid' => $this->remaining($group->where('payment_status', '!=', 'paid')),
                ])
                ->values(),
            'cafe' => [
                'reservations' => $cafe->count(),
                'guests' => (int) $cafe->sum('guest_count'),
                'present' => $cafe->where('attendance', 'present')->count(),
            ],
            'attendance' => [
                'reservations' => $reservations->count(),
                'present' => $reservations->where('attendance', 'present')->count(),
                'absent' => $reservations->where('attendance', 'absent')->count(),
            ],
        ];
    }

    private function buckets(Collection $omakase, Carbon $from, Carbon $to): Collection
    {
        $daily = $from->diffInDays($to) < self::DAILY_UP_TO_DAYS;
        $buckets = collect();
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $end = $daily ? $cursor->copy() : $cursor->copy()->endOfWeek()->startOfDay()->min($to);
            $inBucket = $omakase->filter(fn (Reservation $reservation): bool => $reservation->date->between($cursor, $end));

            $buckets->push([
                'label' => $cursor->locale('id')->translatedFormat($daily ? 'D j' : 'j M'),
                'range' => $daily
                    ? $cursor->locale('id')->translatedFormat('l, j M')
                    : $cursor->locale('id')->translatedFormat('j M').' – '.$end->locale('id')->translatedFormat('j M'),
                'dp' => (int) $inBucket->sum('dp_amount'),
                'settled' => $this->remaining($inBucket->where('payment_status', 'paid')),
                'unpaid' => $this->remaining($inBucket->where('payment_status', '!=', 'paid')),
            ]);

            $cursor = $end->copy()->addDay();
        }

        return $buckets;
    }

    private function remaining(Collection $reservations): int
    {
        return (int) $reservations->sum->remainingAmount();
    }
}
