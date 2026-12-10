<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Models\Seat;
use App\Services\SeatStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared rules for a Daily café visit (date + start time + 1–4 hours, and optionally table seats T1–T5),
 * used by the wizard steps, the final submit and the public seat API.
 *
 * @mixin FormRequest
 */
trait ValidatesCafeVisit
{
    /** Start times are offered every 30 minutes (08:00, 08:30, …). */
    public const START_TIME_PATTERN = '/^([01]\d|2[0-3]):(00|30)$/';

    public const MIN_HOURS = 1;

    public const MAX_HOURS = 4;

    /**
     * Format rules for the visit, plus the seats when $withSeats is true.
     *
     * @return array<string, array<mixed>>
     */
    protected function cafeVisitRules(bool $withSeats): array
    {
        $rules = [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'string', 'regex:'.self::START_TIME_PATTERN],
            'hours' => ['required', 'integer', 'between:'.self::MIN_HOURS.','.self::MAX_HOURS],
        ];

        if ($withSeats) {
            $rules['seats'] = ['required', 'array', 'min:1', 'max:'.Reservation::MAX_SEATS[Reservation::SERVICE_DAILY_CAFE]];
            $rules['seats.*'] = ['required', 'string', 'distinct', Rule::in(Seat::where('zone', Seat::ZONE_TABLE)->pluck('code'))];
        }

        return $rules;
    }

    /**
     * The visit must start in the future and fit inside one opening range of that day (cafe_hours or the date's
     * override). With $checkSeats, the chosen seats must still be free for the whole visit (the controller checks
     * again inside a locked transaction before saving).
     */
    protected function validateCafeVisit(Validator $validator, bool $checkSeats): void
    {
        if ($validator->errors()->hasAny(['date', 'start', 'hours'])) {
            return;
        }

        $startsAt = $this->visitStartsAt();
        $endsAt = $this->visitEndsAt();

        if ($startsAt->isPast()) {
            $validator->errors()->add('start', 'Jam mulai ini sudah lewat. Pilih jam lain.');

            return;
        }

        if (! SeatStatus::isCafeOpen($startsAt, $endsAt)) {
            $validator->errors()->add('start', 'Café tutup di sebagian jam itu. Pilih jam mulai atau durasi lain di dalam jam buka.');

            return;
        }

        if (! $checkSeats || $validator->errors()->has('seats') || $validator->errors()->has('seats.*')) {
            return;
        }

        $taken = SeatStatus::unavailable(
            app(SeatStatus::class)->forCafe($startsAt, $startsAt->format('H:i'), $this->visitHours()),
            $this->seatCodes(),
        );

        if ($taken !== []) {
            $validator->errors()->add('seats', 'Kursi '.implode(', ', $taken).' sudah terisi di jam itu. Pilih kursi lain.');
        }
    }

    /**
     * Indonesian messages for the visit fields.
     *
     * @return array<string, string>
     */
    protected function cafeVisitMessages(): array
    {
        return [
            'date.required' => 'Pilih tanggal kunjungan.',
            'date.date_format' => 'Tanggal tidak valid.',
            'date.after_or_equal' => 'Tanggal sudah lewat. Pilih hari ini atau sesudahnya.',
            'start.required' => 'Pilih jam mulai.',
            'start.regex' => 'Jam mulai harus kelipatan 30 menit, mis. 13:00 atau 13:30.',
            'hours.required' => 'Pilih durasi.',
            'hours.integer' => 'Durasi Daily café 1 sampai 4 jam.',
            'hours.between' => 'Durasi Daily café 1 sampai 4 jam.',
            'seats.required' => 'Pilih minimal 1 kursi.',
            'seats.min' => 'Pilih minimal 1 kursi.',
            'seats.max' => 'Daily café maksimal 5 kursi per reservasi.',
            'seats.*.distinct' => 'Kursi yang sama dipilih dua kali.',
            'seats.*.in' => 'Daily café hanya memakai meja bersama T1–T5.',
        ];
    }

    /**
     * Start of the visit (Asia/Jakarta).
     */
    public function visitStartsAt(): Carbon
    {
        return Carbon::parse($this->input('date').' '.$this->input('start'));
    }

    /**
     * End of the visit.
     */
    public function visitEndsAt(): Carbon
    {
        return $this->visitStartsAt()->addHours($this->visitHours());
    }

    /**
     * Duration in hours.
     */
    public function visitHours(): int
    {
        return (int) $this->input('hours');
    }

    /**
     * Chosen seat codes, sorted (T1, T3, …).
     *
     * @return list<string>
     */
    public function seatCodes(): array
    {
        $codes = array_values(array_map('strval', (array) $this->input('seats', [])));
        sort($codes);

        return $codes;
    }

    /**
     * The visit as route parameters, to link back to a wizard step.
     *
     * @return array{date: mixed, start: mixed, hours: mixed}
     */
    public function visitQuery(): array
    {
        return $this->only(['date', 'start', 'hours']);
    }
}
