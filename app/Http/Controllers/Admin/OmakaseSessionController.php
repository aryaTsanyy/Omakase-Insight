<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OmakaseSessionRequest;
use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OmakaseSessionController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request): View
    {
        $sessions = OmakaseSession::query()
            ->withCount([
                'reservations as active_reservations_count' => fn ($query) => $query->active(),
            ])
            ->with([
                'reservations' => fn ($query) => $query->active()->withCount('seats'),
            ])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $cafeHours = CafeHour::query()
            ->orderBy('day_of_week')
            ->get();

        $cafeHourOverrides = CafeHourOverride::query()
            ->orderBy('date')
            ->orderBy('open_time')
            ->get();

        $weekStart = Carbon::parse($this->resolveWeekStart(null, $request), self::TIMEZONE);

        $cafeReservationCounts = Reservation::query()
            ->active()
            ->where('service_type', Reservation::SERVICE_DAILY_CAFE)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekStart->copy()->addDays(6)->toDateString())
            ->get(['date'])
            ->countBy(fn (Reservation $reservation): string => $reservation->date->toDateString());

        return view('admin.schedule.index', [
            'sessions' => $sessions,
            'cafeHours' => $cafeHours,
            'cafeHourOverrides' => $cafeHourOverrides,
            'cafeReservationCounts' => $cafeReservationCounts,
            'todayCafeReservationCount' => Reservation::query()
                ->active()
                ->where('service_type', Reservation::SERVICE_DAILY_CAFE)
                ->whereDate('date', Carbon::today(self::TIMEZONE)->toDateString())
                ->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedule.create');
    }

    public function store(OmakaseSessionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['start_time'] = $this->normalizeTime($validated['start_time']);
        $validated['duration_minutes'] = $validated['duration_minutes'] ?? 75;
        $validated['capacity'] = $validated['capacity'] ?? 3;
        $validated['is_closed'] = (bool) ($validated['is_closed'] ?? false);

        if (! $validated['is_closed']) {
            $validated['closed_reason'] = null;
        }

        $session = OmakaseSession::query()->create($validated);

        return redirect()
            ->route('admin.schedule.index', ['week' => $this->resolveWeekStart($session->date, $request)])
            ->with('open_day', $request->input('_open_day'))
            ->with('success', 'Sesi Omakase berhasil ditambahkan.');
    }

    public function edit(OmakaseSession $schedule): View
    {
        $schedule->loadCount([
            'reservations as active_reservations_count' => fn ($query) => $query->active(),
        ]);

        return view('admin.schedule.edit', [
            'session' => $schedule,
        ]);
    }

    public function update(OmakaseSessionRequest $request, OmakaseSession $schedule): RedirectResponse
    {
        $validated = $request->validated();

        $validated['start_time'] = $this->normalizeTime($validated['start_time']);
        $validated['duration_minutes'] = $validated['duration_minutes'] ?? $schedule->duration_minutes ?? 75;
        $validated['capacity'] = $validated['capacity'] ?? $schedule->capacity ?? 3;
        $validated['is_closed'] = (bool) ($validated['is_closed'] ?? false);

        if (! $validated['is_closed']) {
            $validated['closed_reason'] = null;
        }

        $schedule->update($validated);

        return redirect()
            ->route('admin.schedule.index', ['week' => $this->resolveWeekStart($schedule->date, $request)])
            ->with('success', 'Sesi Omakase berhasil diperbarui.');
    }

    public function destroy(Request $request, OmakaseSession $schedule): RedirectResponse
    {
        $weekStart = $this->resolveWeekStart($schedule->date, $request);

        if ($schedule->reservations()->exists()) {
            return redirect()
                ->route('admin.schedule.index', ['week' => $weekStart])
                ->with('open_day', $request->input('_open_day'))
                ->with('error', 'Sesi tidak dapat dihapus karena sudah memiliki reservasi. Silakan tutup sesi sebagai gantinya.');
        }

        $schedule->delete();

        return redirect()
            ->route('admin.schedule.index', ['week' => $weekStart])
            ->with('open_day', $request->input('_open_day'))
            ->with('success', 'Sesi Omakase berhasil dihapus.');
    }

    /**
     * Buka atau tutup satu sesi dari panel "Atur" tanpa mengubah data lain. Reservasi yang sudah masuk tetap tersimpan.
     */
    public function toggle(Request $request, OmakaseSession $schedule): RedirectResponse
    {
        $redirect = redirect()
            ->route('admin.schedule.index', ['week' => $this->resolveWeekStart($schedule->date, $request)])
            ->with('open_day', $request->input('_open_day'));

        if ($schedule->date->lt(Carbon::today(self::TIMEZONE))) {
            return $redirect->with('error', 'Sesi yang sudah lewat tidak dapat dibuka atau ditutup.');
        }

        $isClosing = ! $schedule->is_closed;
        $slot = substr((string) $schedule->start_time, 0, 5);

        $schedule->update([
            'is_closed' => $isClosing,
            'closed_reason' => $isClosing ? $schedule->closed_reason : null,
        ]);

        return $redirect->with('success', $isClosing
            ? "Sesi {$slot} ditutup. Reservasi yang sudah masuk tetap tersimpan."
            : "Sesi {$slot} dibuka kembali.");
    }

    /**
     * Tutup semua sesi Omakase yang masih buka pada satu tanggal. Reservasi yang sudah masuk tetap tersimpan.
     */
    public function closeDay(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            ['date' => ['required', 'date', 'after_or_equal:today']],
            [
                'date.required' => 'Tanggal wajib diisi.',
                'date.date' => 'Format tanggal tidak valid.',
                'date.after_or_equal' => 'Tanggal yang sudah lewat tidak dapat diubah.',
            ],
        );

        $closedCount = OmakaseSession::query()
            ->whereDate('date', $validated['date'])
            ->where('is_closed', false)
            ->update(['is_closed' => true]);

        $redirect = redirect()
            ->route('admin.schedule.index', ['week' => $this->resolveWeekStart($validated['date'], $request)])
            ->with('open_day', $request->input('_open_day'));

        if ($closedCount === 0) {
            return $redirect->with('error', 'Tidak ada sesi Omakase yang masih buka pada tanggal ini.');
        }

        return $redirect->with('success', "{$closedCount} sesi Omakase ditutup. Reservasi yang sudah masuk tetap tersimpan.");
    }

    private function resolveWeekStart(mixed $date, Request $request): string
    {
        $candidate = $date ?: ($request->input('week') ?? $request->query('week'));

        try {
            $parsed = $candidate
                ? Carbon::parse($candidate, self::TIMEZONE)
                : Carbon::today(self::TIMEZONE);
        } catch (\Throwable) {
            $parsed = Carbon::today(self::TIMEZONE);
        }

        return $parsed->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
