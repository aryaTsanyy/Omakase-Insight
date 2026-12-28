<?php

namespace App\Services;

use App\Models\OmakaseSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LiveRoom
{
    public function __construct(private SeatStatus $seatStatus) {}

    public function snapshot(): array
    {
        $now = now();
        $session = SeatStatus::currentOrNextSession();

        $bar = $session
            ? $this->seatStatus->forSession($session)
            : collect(['B1', 'B2', 'B3'])->map(fn (string $code): array => ['code' => $code, 'status' => SeatStatus::BLOCKED]);
        $table = $this->seatStatus->forCafe($now->toDateString(), $now->format('H:i:s'), 1, allowStarted: true);

        $cafeIsOpen = SeatStatus::isCafeOpen($now, $now->copy()->addHour());

        return [
            // Hanya kode dan status, karena hasil SeatStatus juga membawa data reservasi tamu.
            'data' => $bar->concat($table)->map(fn (array $seat): array => ['code' => $seat['code'], 'status' => $seat['status']])->all(),
            'bar' => $this->summary($bar, $this->barText($session, $now)),
            'table' => $this->summary($table, $cafeIsOpen ? 'The café is open right now.' : 'The café is not taking guests right now.'),
        ];
    }

    private function summary(Collection $seats, string $text): array
    {
        return [
            'free' => $seats->where('status', SeatStatus::AVAILABLE)->count(),
            'total' => $seats->count(),
            'text' => $text,
        ];
    }

    private function barText(?OmakaseSession $session, Carbon $now): string
    {
        if ($session === null) {
            return 'No omakase sitting is scheduled yet.';
        }

        $startsAt = $session->startsAt();

        return match (true) {
            $startsAt->lte($now) => "The {$startsAt->format('H:i')} omakase sitting is in session.",
            $startsAt->isToday() => "Next omakase sitting: today, {$startsAt->format('H:i')}.",
            default => "Next omakase sitting: {$startsAt->format('D j M, H:i')}.",
        };
    }
}
