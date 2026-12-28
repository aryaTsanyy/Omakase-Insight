@php
    $timezone = 'Asia/Jakarta';
    $today = \Illuminate\Support\Carbon::today($timezone);
    $todayStr = $today->toDateString();

    $cafeHours = \App\Models\CafeHour::query()->get()->keyBy('day_of_week');

    $weekdayHour = $cafeHours->get(1);
    $weekendHour = $cafeHours->get(6);

    $weekdayOpen = $weekdayHour && ! $weekdayHour->is_closed ? substr((string) $weekdayHour->open_time, 0, 2) . '–' . substr((string) $weekdayHour->close_time, 0, 2) : '08–19';

    $weekendOpen = $weekendHour && ! $weekendHour->is_closed ? substr((string) $weekendHour->open_time, 0, 2) . '–' . substr((string) $weekendHour->close_time, 0, 2) : '17–20';

    $nextSession = \App\Models\OmakaseSession::query()
        ->withCount([
            'reservations as active_reservations_count' => fn ($q) => $q->whereIn('status', ['hold', 'confirmed']),
        ])
        ->whereDate('date', '>=', $todayStr)
        ->where('is_closed', false)
        ->orderBy('date')
        ->orderBy('start_time')
        ->first();

    $bookingUrl = \Illuminate\Support\Facades\Route::has('site.reservations.omakase')
        ? route('site.reservations.omakase', $nextSession ? ['session_id' => $nextSession->id] : [])
        : (\Illuminate\Support\Facades\Route::has('site.reservations.create')
            ? route('site.reservations.create', array_filter([
                'service' => 'omakase',
                'session_id' => $nextSession?->id,
            ]))
            : url('/reservations/omakase' . ($nextSession ? '?session_id=' . $nextSession->id : '')));

    $sittingsUrl = \Illuminate\Support\Facades\Route::has('site.schedule.index')
        ? route('site.schedule.index')
        : '#upcoming-sittings';

    $upcomingSessionsByDate = \App\Models\OmakaseSession::query()
        ->withCount([
            'reservations as active_reservations_count' => fn ($q) => $q->whereIn('status', ['hold', 'confirmed']),
        ])
        ->whereDate('date', '>=', $todayStr)
        ->orderBy('date')
        ->orderBy('start_time')
        ->get()
        ->groupBy(fn ($item) => \Illuminate\Support\Carbon::parse($item->date)->toDateString())
        ->take(4);
@endphp

<div class="mx-auto max-w-[1392px] space-y-14">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <h2 class="font-display text-4xl sm:text-5xl lg:text-[56px] font-light leading-[1.08] tracking-tight text-[#2C1810]">
            Reserve a caf&eacute; seat, or<br>
            <span class="italic md:ml-14 inline-block">book the omakase.</span>
        </h2>

        <p class="text-sm sm:text-base font-light leading-relaxed text-[#2C1810]/80 md:max-w-[260px] md:pb-1">
            Daily caf&eacute; on weekdays. A small, booked omakase on weekends.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <article class="rounded-[28px] border border-[#E5DDD3] bg-[#FBF8F3] p-8 sm:p-10 flex flex-col justify-between min-h-[260px]">
            <div class="space-y-8">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#2C1810]/80">
                    Daily Caf&eacute;
                </p>

                <div class="flex items-center justify-between gap-4 border-b border-[#E5DDD3] pb-4 text-sm">
                    <span class="text-[#2C1810]/70">Open</span>
                    <span class="font-medium text-[#2C1810] text-right">
                        Mon&ndash;Fri {{ $weekdayOpen }} &middot; Sat&ndash;Sun {{ $weekendOpen }}
                    </span>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-6">
                <a
                    href="#cafe"
                    class="inline-flex items-center justify-center rounded-full border border-[#2C1810] px-6 py-2.5 text-sm font-medium text-[#2C1810] transition hover:bg-[#2C1810] hover:text-[#FBF8F3]"
                >
                    See the menu
                </a>

                <a
                    href="#cafe"
                    class="text-sm font-medium text-[#2C1810] underline underline-offset-4 transition hover:opacity-70"
                >
                    How to find us
                </a>
            </div>
        </article>

        <article class="rounded-[28px] bg-[#26110A] p-8 sm:p-10 text-[#FBF8F3] flex flex-col justify-between min-h-[260px]">
            <div class="space-y-6">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#FBF8F3]/80">
                    Omakase &middot; Booked Sitting
                </p>

                <div class="space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-4 border-b border-[#FBF8F3]/15 pb-4">
                        <span class="text-[#FBF8F3]/75">When</span>
                        <span class="font-medium text-[#FBF8F3] text-right">
                            Sat&ndash;Sun &middot; 10:00, 12:30, 15:00
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-4 border-b border-[#FBF8F3]/15 pb-4">
                        <span class="text-[#FBF8F3]/75">Price</span>
                        <span class="font-medium text-[#FBF8F3] text-right">
                            Rp 125.000 per seat
                        </span>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-6">
                <a
                    href="#"
                    class="inline-flex items-center justify-center rounded-full border border-[#FBF8F3]/70 px-6 py-2.5 text-sm font-medium text-[#FBF8F3] transition hover:bg-[#FBF8F3] hover:text-[#26110A]"
                >
                    See sittings
                </a>

                <a
                    href="{{ $bookingUrl }}"
                    class="text-sm font-medium text-[#FBF8F3] underline underline-offset-4 transition hover:opacity-75"
                >
                    Book a seat
                </a>
            </div>
        </article>
    </div>
</div>