<?php

namespace App\Services;

use App\Models\OmakaseSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * "Live from the room" on the homepage: the bar seats of the current or next Omakase sitting, and the sharing table for
 * a one-hour café visit from now. Statuses come from SeatStatus, so the homepage, wizard and admin always agree.
 */
class LiveRoom
{
    public function __construct(private SeatStatus $seatStatus) {}

    /**
     * @return array{now: Carbon, bar: Collection, bar_free: int, bar_text: string, table: Collection, table_free: int, table_text: string}
     */
    public function snapshot(): array
    {
        $now = now();
        $session = SeatStatus::currentOrNextSession();

        $bar = $session
            ? $this->seatStatus->forSession($session)
            : collect(['B1', 'B2', 'B3'])->map(fn (string $code): array => ['code' => $code, 'status' => SeatStatus::BLOCKED]);
        $table = $this->seatStatus->forCafe($now->toDateString(), $now->format('H:i:s'), 1, allowStarted: true);

        $tableFree = $table->where('status', SeatStatus::AVAILABLE)->count();
        $cafeIsOpen = SeatStatus::isCafeOpen($now, $now->copy()->addHour());

        return [
            'now' => $now,
            'bar' => $bar,
            'bar_free' => $bar->where('status', SeatStatus::AVAILABLE)->count(),
            'bar_text' => $this->barText($session, $now),
            'table' => $table,
            'table_free' => $tableFree,
            'table_text' => $cafeIsOpen
                ? "The café is open, {$tableFree} of {$table->count()} table seats are free right now."
                : 'The café is not taking guests right now.',
        ];
    }

    private function barText(?OmakaseSession $session, Carbon $now): string
    {
        if ($session === null) {
            return 'No omakase sitting is scheduled yet.';
        }

        $startsAt = Carbon::parse($session->date->toDateString().' '.$session->start_time);

        return match (true) {
            $startsAt->lte($now) => "The {$startsAt->format('H:i')} omakase sitting is in session.",
            $startsAt->isToday() => "Next omakase sitting: today, {$startsAt->format('H:i')}.",
            default => "Next omakase sitting: {$startsAt->format('D j M, H:i')}.",
        };
    }
}
