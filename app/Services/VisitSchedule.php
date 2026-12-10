<?php

namespace App\Services;

use App\Http\Requests\CafeVisitRequest;
use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use App\Models\OmakaseSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data for wizard step 01 (Visit & Schedule), one page for both services (Figma "01 Visit & Schedule" and
 * "01 Visit & Schedule (Daily café)", switched with a 250 ms dissolve). Both panels are rendered at once so the
 * guest can switch without loading a page; the query string (month, date, start, hours) applies to the active one.
 */
class VisitSchedule
{
    public const OMAKASE = 'omakase';

    public const CAFE = 'cafe';

    /** Minutes between the Daily café start times. */
    private const START_STEP_MINUTES = 30;

    /** Indonesian day names for the opening hours caption, ISO weekday 1 = Senin. */
    private const DAY_NAMES = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Batch labels by start time (Figma: Morning, Noon, Afternoon). */
    private const BATCH_NAMES = ['10:00:00' => 'Morning', '12:30:00' => 'Noon', '15:00:00' => 'Afternoon'];

    /**
     * View data for the step 01 page with $type active.
     *
     * @return array{type: string, omakase: array<string, mixed>, cafe: array<string, mixed>}
     */
    public function page(Request $request, string $type): array
    {
        return [
            'type' => $type,
            'omakase' => $this->omakase($type === self::OMAKASE ? $request->query() : []),
            'cafe' => $this->cafe($type === self::CAFE ? $request->query() : []),
        ];
    }

    /**
     * Omakase panel: upcoming open sessions of the shown month, grouped by day, each day with its batches.
     *
     * @param  array<string, mixed>  $query
     * @return array{month: Carbon, sessionDates: Collection<int, string>, selectedDate: ?string, batchesByDate: array<string, list<array<string, mixed>>>, dateLabels: array<string, string>}
     */
    public function omakase(array $query): array
    {
        $firstSessionDate = OmakaseSession::query()
            ->whereDate('date', '>=', today())
            ->where('is_closed', false)
            ->min('date');
        $month = $this->month($query, $firstSessionDate ? Carbon::parse($firstSessionDate) : null);

        $sessions = OmakaseSession::query()
            ->whereBetween('date', [max($month->toDateString(), today()->toDateString()), $month->copy()->endOfMonth()->toDateString()])
            ->where('is_closed', false)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->reject(fn (OmakaseSession $session): bool => Carbon::parse($session->date->toDateString().' '.$session->start_time)->isPast())
            ->groupBy(fn (OmakaseSession $session): string => $session->date->toDateString());

        $batchesByDate = $sessions->map(fn (Collection $daySessions): array => $daySessions->values()
            ->map(fn (OmakaseSession $session, int $index): array => [
                'id' => $session->id,
                'url' => route('site.reservations.seats', $session),
                'time' => substr($session->start_time, 0, 5),
                'name' => self::BATCH_NAMES[$session->start_time] ?? 'Batch',
                'batch' => $index + 1,
                'topic' => $session->shared_topic ?? 'Akan diumumkan',
                'brewer' => $session->brewer_name ?? '—',
                'capacity' => $session->capacity,
                'seatsLeft' => $session->seatsLeft(),
            ])
            ->all());

        return [
            'month' => $month,
            'sessionDates' => $sessions->keys(),
            'selectedDate' => $this->selectedDate($query, $sessions->keys()),
            'batchesByDate' => $batchesByDate->all(),
            'dateLabels' => $this->dateLabels($sessions->keys()),
        ];
    }

    /**
     * Daily café panel: open days of the shown month, each with its start times (every 30 minutes) and the longest
     * duration that still fits before closing.
     *
     * @param  array<string, mixed>  $query
     * @return array{month: Carbon, openDates: Collection<int, string>, selectedDate: ?string, startTimesByDate: array<string, list<array{time: string, maxHours: int}>>, dateLabels: array<string, string>, selectedStart: string, selectedHours: int, hoursCaption: string}
     */
    public function cafe(array $query): array
    {
        $month = $this->month($query);
        $standardHours = CafeHour::query()->orderBy('day_of_week')->get();
        $overrides = CafeHourOverride::query()
            ->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('open_time')
            ->get()
            ->groupBy(fn (CafeHourOverride $override): string => $override->date->toDateString());

        $startTimes = collect(Carbon::parse($month)->daysUntil($month->copy()->endOfMonth()))
            ->filter(fn (Carbon $day): bool => $day->gte(today()))
            ->mapWithKeys(fn (Carbon $day): array => [
                $day->toDateString() => $this->startTimes($day, $overrides->get($day->toDateString()) ?? $standardHours->where('day_of_week', $day->dayOfWeekIso)),
            ])
            ->filter(fn (array $times): bool => $times !== []);

        return [
            'month' => $month,
            'openDates' => $startTimes->keys(),
            'selectedDate' => $this->selectedDate($query, $startTimes->keys()),
            'startTimesByDate' => $startTimes->all(),
            'dateLabels' => $this->dateLabels($startTimes->keys()),
            'selectedStart' => is_string($query['start'] ?? null) ? $query['start'] : '',
            'selectedHours' => (int) ($query['hours'] ?? 2),
            'hoursCaption' => $this->hoursCaption($standardHours),
        ];
    }

    /**
     * The shown month: ?month=2026-12, else the month of ?date=, else the month of $fallback (the first Omakase
     * session), else this month. Never before this month.
     *
     * @param  array<string, mixed>  $query
     */
    private function month(array $query, ?Carbon $fallback = null): Carbon
    {
        $month = Carbon::parse($this->validMonth($query['month'] ?? null) ?? $this->validDate($query['date'] ?? null) ?? $fallback ?? today())->startOfMonth();

        return $month->lt(today()->startOfMonth()) ? today()->startOfMonth() : $month;
    }

    /**
     * The requested day when it can be booked, else the first bookable day of the month.
     *
     * @param  array<string, mixed>  $query
     * @param  Collection<int, string>  $dates
     */
    private function selectedDate(array $query, Collection $dates): ?string
    {
        $requested = (string) ($query['date'] ?? '');

        return $dates->contains($requested) ? $requested : $dates->first();
    }

    /**
     * Short Indonesian label per day for the reservation summary ("Sab, 12 Des").
     *
     * @param  Collection<int, string>  $dates
     * @return array<string, string>
     */
    private function dateLabels(Collection $dates): array
    {
        return $dates->mapWithKeys(fn (string $date): array => [$date => Carbon::parse($date)->locale('id')->translatedFormat('D, j M')])->all();
    }

    /**
     * Start times of one day, every 30 minutes inside each open range, with the longest duration that still fits
     * before closing (max 4 hours). Times already past are left out.
     *
     * @param  Collection<int, CafeHour|CafeHourOverride>  $ranges
     * @return list<array{time: string, maxHours: int}>
     */
    private function startTimes(Carbon $day, Collection $ranges): array
    {
        $times = [];

        foreach ($ranges as $range) {
            if ($range->is_closed || $range->open_time === null || $range->close_time === null) {
                continue;
            }

            $closesAt = Carbon::parse($day->toDateString().' '.$range->close_time);
            $startsAt = Carbon::parse($day->toDateString().' '.$range->open_time);

            for (; $startsAt->copy()->addHour()->lte($closesAt); $startsAt->addMinutes(self::START_STEP_MINUTES)) {
                if ($startsAt->isPast()) {
                    continue;
                }

                $times[] = [
                    'time' => $startsAt->format('H:i'),
                    'maxHours' => (int) min(CafeVisitRequest::MAX_HOURS, intdiv((int) $startsAt->diffInMinutes($closesAt), 60)),
                ];
            }
        }

        return $times;
    }

    /**
     * Standard hours caption, consecutive days with the same hours joined: "Senin–Jumat 08:00–19:00 · Sabtu–Minggu 17:00–20:00".
     *
     * @param  Collection<int, CafeHour>  $standardHours
     */
    private function hoursCaption(Collection $standardHours): string
    {
        $groups = [];

        foreach ($standardHours as $hours) {
            $label = $hours->is_closed || $hours->open_time === null
                ? 'Tutup'
                : substr($hours->open_time, 0, 5).'–'.substr($hours->close_time, 0, 5);
            $day = (int) $hours->day_of_week;
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['label'] === $label && $groups[$last]['to'] === $day - 1) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'label' => $label];
            }
        }

        return collect($groups)
            ->map(fn (array $group): string => self::DAY_NAMES[$group['from']]
                .($group['to'] !== $group['from'] ? '–'.self::DAY_NAMES[$group['to']] : '')
                .' '.$group['label'])
            ->implode(' · ');
    }

    /**
     * "2026-12-01" from ?month=2026-12, or null when missing or malformed.
     */
    private function validMonth(mixed $month): ?string
    {
        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month.'-01' : null;
    }

    /**
     * "2026-12-14" from the query, or null when missing or malformed.
     */
    private function validDate(mixed $date): ?string
    {
        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false ? $date : null;
    }
}
