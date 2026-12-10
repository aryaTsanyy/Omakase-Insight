<?php

namespace App\Services;

use App\Models\CafeHour;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The one source of seat status (PRD bagian 7). Nothing is stored on the seats table: each status is computed from
 * the reservations that occupy a seat (confirmed, or a hold whose hold_expires_at is still in the future).
 *
 * Used by the reservation wizard, the seat APIs and, later, the 3D seat map and the admin room map.
 */
class SeatStatus
{
    public const AVAILABLE = 'available';

    public const HELD = 'held';

    public const BOOKED = 'booked';

    public const BLOCKED = 'blocked';

    /** Screen labels (Figma legend: Tersedia / Dipilih / Terisi). */
    public const LABELS = [
        self::AVAILABLE => 'Tersedia',
        self::HELD => 'Ditahan',
        self::BOOKED => 'Terisi',
        self::BLOCKED => 'Ditutup',
    ];

    /**
     * Status of the bar seats (B1–B3) for one Omakase session. With $allowStarted (admin walk-in) a session that has
     * started but not ended yet is still open.
     *
     * @return Collection<int, array{code: string, zone: string, status: string, held_until: Carbon|null, reservation: Reservation|null}>
     */
    public function forSession(OmakaseSession $session, bool $allowStarted = false): Collection
    {
        $startsAt = Carbon::parse($session->date->toDateString().' '.$session->start_time);
        $closesAt = $allowStarted ? $startsAt->copy()->addMinutes($session->duration_minutes) : $startsAt;

        $reservations = $session->reservations()
            ->active()
            ->with(['seats', 'guest'])
            ->get();

        return $this->build(
            Seat::where('zone', Seat::ZONE_BAR)->orderBy('sort_order')->get(),
            $reservations,
            isBlocked: $session->is_closed || $closesAt->isPast(),
        );
    }

    /**
     * The Omakase session the admin Room Map follows: the one running now, else the next open one (null if none).
     */
    public static function currentOrNextSession(): ?OmakaseSession
    {
        return OmakaseSession::query()
            ->whereDate('date', '>=', today())
            ->where('is_closed', false)
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(20)
            ->get()
            ->first(fn (OmakaseSession $session): bool => Carbon::parse($session->date->toDateString().' '.$session->start_time)
                ->addMinutes($session->duration_minutes)
                ->isFuture());
    }

    /**
     * Status of the shared table seats (T1–T5) for a Daily café visit on a date, from a start time, for some hours.
     * With $allowStarted (admin walk-in) a visit whose start time has just passed is still open.
     *
     * @return Collection<int, array{code: string, zone: string, status: string, held_until: Carbon|null, reservation: Reservation|null}>
     */
    public function forCafe(Carbon|string $date, string $startTime, int $hours, bool $allowStarted = false): Collection
    {
        $startsAt = Carbon::parse(Carbon::parse($date)->toDateString().' '.$startTime);
        $endsAt = $startsAt->copy()->addHours($hours);

        $reservations = Reservation::query()
            ->active()
            ->overlapping($startsAt->toDateString(), $startsAt->format('H:i:s'), $endsAt->format('H:i:s'))
            ->with(['seats', 'guest'])
            ->get();

        return $this->build(
            Seat::where('zone', Seat::ZONE_TABLE)->orderBy('sort_order')->get(),
            $reservations,
            isBlocked: ($startsAt->isPast() && ! $allowStarted) || ! static::isCafeOpen($startsAt, $endsAt),
        );
    }

    /**
     * Whether the whole visit fits inside one opening range of that day (an override for the date wins over the standard hours).
     */
    public static function isCafeOpen(Carbon $startsAt, Carbon $endsAt): bool
    {
        if (! $startsAt->isSameDay($endsAt)) {
            return false;
        }

        $start = $startsAt->format('H:i:s');
        $end = $endsAt->format('H:i:s');

        return CafeHour::forDate($startsAt)->contains(
            fn ($hours): bool => ! $hours->is_closed
                && $hours->open_time !== null
                && $hours->close_time !== null
                && $hours->open_time <= $start
                && $hours->close_time >= $end,
        );
    }

    /**
     * Codes from $codes that can no longer be picked (anything that is not "available").
     *
     * @param  Collection<int, array{code: string, status: string}>  $seats
     * @param  list<string>  $codes
     * @return list<string>
     */
    public static function unavailable(Collection $seats, array $codes): array
    {
        return $seats
            ->whereIn('code', $codes)
            ->reject(fn (array $seat): bool => $seat['status'] === self::AVAILABLE)
            ->pluck('code')
            ->values()
            ->all();
    }

    /**
     * Give every seat its status from the reservations that occupy it.
     *
     * @param  Collection<int, Seat>  $seats
     * @param  Collection<int, Reservation>  $reservations
     * @return Collection<int, array{code: string, zone: string, status: string, held_until: Carbon|null, reservation: Reservation|null}>
     */
    private function build(Collection $seats, Collection $reservations, bool $isBlocked): Collection
    {
        return $seats->map(function (Seat $seat) use ($reservations, $isBlocked): array {
            $reservation = $reservations->first(
                fn (Reservation $reservation): bool => $reservation->seats->contains('id', $seat->id),
            );

            $status = match (true) {
                $reservation?->status === Reservation::STATUS_HOLD => self::HELD,
                $reservation !== null => self::BOOKED,
                $isBlocked => self::BLOCKED,
                default => self::AVAILABLE,
            };

            return [
                'code' => $seat->code,
                'zone' => $seat->zone,
                'status' => $status,
                'held_until' => $status === self::HELD ? $reservation->hold_expires_at : null,
                'reservation' => $reservation,
            ];
        })->values();
    }
}
