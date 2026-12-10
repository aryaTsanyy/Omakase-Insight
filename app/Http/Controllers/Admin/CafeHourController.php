<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CafeHourRequest;
use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CafeHourController extends Controller
{
    public function store(CafeHourRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isClosed = (bool) ($validated['is_closed'] ?? false);

        $openTime = $isClosed || empty($validated['open_time'])
            ? null
            : $this->normalizeTime($validated['open_time']);

        $closeTime = $isClosed || empty($validated['close_time'])
            ? null
            : $this->normalizeTime($validated['close_time']);

        if (! empty($validated['date'])) {
            $dates = collect([$validated['date'], ...($validated['apply_dates'] ?? [])])
                ->map(fn (string $date): string => Carbon::parse($date, 'Asia/Jakarta')->toDateString())
                ->unique();

            foreach ($dates as $date) {
                CafeHourOverride::query()->updateOrCreate(
                    ['date' => $date],
                    [
                        'open_time' => $openTime,
                        'close_time' => $closeTime,
                        'is_closed' => $isClosed,
                        'preset' => $validated['preset'] ?? null,
                    ],
                );
            }

            $week = Carbon::parse($validated['date'], 'Asia/Jakarta')
                ->startOfWeek(Carbon::MONDAY)
                ->toDateString();

            return redirect()
                ->route('admin.schedule.index', ['week' => $week])
                ->with('open_day', $request->input('_open_day'))
                ->with('success', $dates->count() > 1
                    ? "Pengaturan jam café berhasil disimpan untuk {$dates->count()} tanggal."
                    : 'Pengaturan jam café pada tanggal tersebut berhasil disimpan.');
        }

        if (! empty($validated['day_of_week'])) {
            CafeHour::query()->updateOrCreate(
                ['day_of_week' => (int) $validated['day_of_week']],
                [
                    'open_time' => $openTime,
                    'close_time' => $closeTime,
                    'is_closed' => $isClosed,
                ],
            );

            return redirect()
                ->route('admin.schedule.index')
                ->with('success', 'Jam operasional café standar berhasil diperbarui.');
        }

        return redirect()
            ->route('admin.schedule.index')
            ->with('error', 'Pilih hari dalam sepekan atau tanggal khusus terlebih dahulu.');
    }

    public function resetWeekOverrides(Request $request): RedirectResponse
    {
        $weekParam = $request->input('week');
        $weekStart = $weekParam
            ? Carbon::parse($weekParam, 'Asia/Jakarta')->startOfWeek(Carbon::MONDAY)
            : Carbon::today('Asia/Jakarta')->startOfWeek(Carbon::MONDAY);

        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        CafeHourOverride::query()
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString())
            ->delete();

        return redirect()
            ->route('admin.schedule.index', ['week' => $weekStart->toDateString()])
            ->with('success', 'Semua override minggu ini telah dikembalikan ke jam standar.');
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
