<?php

namespace App\Services;

use App\Models\CafeHour;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Satu-satunya sumber status kursi, dihitung dari reservasi yang masih aktif.
class SeatStatus
{
    public const AVAILABLE = 'available';

    public const HELD = 'held';

    public const BOOKED = 'booked';

    public const BLOCKED = 'blocked';

    public const LABELS = [
        self::AVAILABLE => 'Tersedia',
        self::HELD => 'Ditahan',
        self::BOOKED => 'Terisi',
        self::BLOCKED => 'Ditutup',
    ];

    // $allowStarted: tamu walk-in masih boleh masuk ke sesi yang sudah mulai tapi belum selesai.
    public function forSession(OmakaseSession $session, bool $allowStarted = false): Collection
    {
        $closesAt = $allowStarted ? $session->endsAt() : $session->startsAt();

        $reservations = $session->reservations()
            ->active()
            ->with(['seats', 'guest'])
            ->get();

        $seats = $this->build(
            Seat::where('zone', Seat::ZONE_BAR)->orderBy('sort_order')->get(),
            $reservations,
            isBlocked: $session->is_closed || $closesAt->isPast(),
        );

        // Kursi kosong yang melebihi sisa kapasitas sesi ikut ditutup.
        $free = $session->capacity - $seats->whereNotNull('reservation')->count();

        return $seats->map(function (array $seat) use (&$free): array {
            if ($seat['status'] === self::AVAILABLE && $free-- <= 0) {
                $seat['status'] = self::BLOCKED;
            }

            return $seat;
        });
    }

    public static function currentOrNextSession(): ?OmakaseSession
    {
        return OmakaseSession::query()
            ->whereDate('date', '>=', today())
            ->where('is_closed', false)
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(20)
            ->get()
            ->first(fn (OmakaseSession $session): bool => $session->endsAt()->isFuture());
    }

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

    public function forRoomMap(?OmakaseSession $session): Collection
    {
        $now = now();

        return collect($session ? $this->forSession($session) : [])
            ->concat($this->forCafe($now, $now->format('H:i:s'), 1, allowStarted: true));
    }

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

    public static function unavailable(Collection $seats, array $codes): array
    {
        return $seats
            ->whereIn('code', $codes)
            ->reject(fn (array $seat): bool => $seat['status'] === self::AVAILABLE)
            ->pluck('code')
            ->values()
            ->all();
    }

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
