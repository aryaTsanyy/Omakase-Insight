<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OmakaseSessionRequest;
use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use App\Models\OmakaseSession;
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
                'reservations as active_reservations_count' => fn ($query) => $query->whereIn('status', ['hold', 'confirmed']),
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

        return view('admin.schedule.index', [
            'sessions' => $sessions,
            'cafeHours' => $cafeHours,
            'cafeHourOverrides' => $cafeHourOverrides,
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
            ->with('success', 'Sesi Omakase berhasil ditambahkan.');
    }

    public function edit(OmakaseSession $schedule): View
    {
        $schedule->loadCount([
            'reservations as active_reservations_count' => fn ($query) => $query->whereIn('status', ['hold', 'confirmed']),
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
                ->with('error', 'Sesi tidak dapat dihapus karena sudah memiliki reservasi. Silakan tutup sesi sebagai gantinya.');
        }

        $schedule->delete();

        return redirect()
            ->route('admin.schedule.index', ['week' => $weekStart])
            ->with('success', 'Sesi Omakase berhasil dihapus.');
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
        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}