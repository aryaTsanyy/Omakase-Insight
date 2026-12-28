@php
    $timezone = 'Asia/Jakarta';
    $today = \Illuminate\Support\Carbon::today($timezone);
    $todayStr = $today->toDateString();
    $isoToday = $today->dayOfWeekIso;

    // Ambil jadwal sesi Omakase mulai hari ini ke depan (dikelompokkan per tanggal, maksimal 7 tanggal terdekat)
    $upcomingSessionsByDate = \App\Models\OmakaseSession::query()
        ->whereDate('date', '>=', $todayStr)
        ->orderBy('date')
        ->orderBy('start_time')
        ->get()
        ->groupBy(fn ($item) => \Illuminate\Support\Carbon::parse($item->date)->toDateString())
        ->take(7);

    // Hitung status jam operasional Daily café hari ini (override > jam standar > default)
    $todayOverride = \App\Models\CafeHourOverride::query()
        ->whereDate('date', $todayStr)
        ->first();

    $todayStandard = \App\Models\CafeHour::query()
        ->where('day_of_week', $isoToday)
        ->first();

    $isWeekendToday = in_array($isoToday, [6, 7], true);
    $cafeTodayLabel = $isWeekendToday ? '17:00 – 20:00 WIB' : '08:00 – 19:00 WIB';
    $cafeTodayClosed = false;

    if ($todayOverride) {
        if ($todayOverride->is_closed) {
            $cafeTodayClosed = true;
            $cafeTodayLabel = 'Tutup hari ini';
        } else {
            $cafeTodayLabel = substr((string) $todayOverride->open_time, 0, 5)
                . ' – '
                . substr((string) $todayOverride->close_time, 0, 5)
                . ' WIB';
        }
    } elseif ($todayStandard) {
        if ($todayStandard->is_closed) {
            $cafeTodayClosed = true;
            $cafeTodayLabel = 'Libur rutin';
        } else {
            $cafeTodayLabel = substr((string) $todayStandard->open_time, 0, 5)
                . ' – '
                . substr((string) $todayStandard->close_time, 0, 5)
                . ' WIB';
        }
    }

    // Rincian di kiri (Figma: "Book a seat")
    $sessionFacts = [
        'Length' => '75 minutes',
        'Seats' => '3 at the bar',
        'Price' => 'Rp '.number_format(\App\Models\Reservation::OMAKASE_SEAT_PRICE, 0, ',', '.').' per seat',
        'Deposit' => '50% per seat, paid online',
        'You keep' => 'Kartu Insight · 15% off the café',
        'Daily café hari ini' => $cafeTodayLabel,
    ];
@endphp

<div class="grid items-start gap-12 lg:grid-cols-2 lg:gap-[72px]">
    {{-- Kiri: rincian sesi --}}
    <div>
        <p class="text-overline font-bold uppercase text-roast-muted">Book a seat</p>
        <h3 class="mt-4 font-serif text-[34px] italic leading-[1.05] tracking-[-0.02em] text-roast-text sm:text-[52px]">Sat &amp; Sun · 10:00 · 12:30 · 15:00</h3>
        <dl class="mt-6 text-sm">
            @foreach ($sessionFacts as $label => $value)
                <div class="flex justify-between gap-6 border-b border-white/15 py-4">
                    <dt class="text-roast-muted">{{ $label }}</dt>
                    <dd class="text-right text-roast-text">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-6 text-label text-roast-muted">About three cups of coffee in total. Tell us about allergies when we confirm.</p>
    </div>

    {{-- Kanan: pilih tanggal, lalu batch --}}
    @if ($upcomingSessionsByDate->isEmpty())
        <div class="rounded-[32px] border border-white/15 bg-white/[.06] p-10 text-center">
            <p class="font-serif text-[32px] leading-[1.1] text-roast-text">No sittings scheduled yet</p>
            <p class="mt-3 text-sm text-roast-muted">The next weekend sittings are being planned. Please check back soon.</p>
        </div>
    @else
        <div x-data="{ date: @js($upcomingSessionsByDate->keys()->first()) }">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih tanggal sesi">
                @foreach ($upcomingSessionsByDate->keys() as $dateStr)
                    <button
                        type="button"
                        @click="date = @js($dateStr)"
                        :aria-pressed="(date === @js($dateStr)).toString()"
                        :class="date === @js($dateStr) ? 'border-white bg-white text-ink' : 'border-white/25 text-roast-text hover:bg-white/10'"
                        class="rounded-full border px-4 py-2 text-label font-medium transition"
                    >{{ \Illuminate\Support\Carbon::parse($dateStr)->format('D j M') }}</button>
                @endforeach
            </div>

            @foreach ($upcomingSessionsByDate as $dateStr => $daySessions)
                <ul class="mt-6" x-show="date === @js($dateStr)" @unless ($loop->first) x-cloak @endunless>
                    @foreach ($daySessions as $session)
                        @php
                            $startsAt = \Illuminate\Support\Carbon::parse($dateStr.' '.$session->start_time, $timezone);
                            $endsAt = $startsAt->copy()->addMinutes($session->duration_minutes ?? 75);
                            $remaining = $session->seatsLeft();
                            $isClosed = (bool) $session->is_closed;
                            $hasStarted = $startsAt->isPast();
                            $isBookable = ! $isClosed && ! $hasStarted && $remaining > 0;

                            $statusLabel = match (true) {
                                $isClosed => 'Closed',
                                $hasStarted => 'Started',
                                $remaining === 0 => 'Full',
                                default => $remaining.' of '.$session->capacity.' left',
                            };
                        @endphp

                        <li class="flex items-center gap-5 border-b border-white/15 py-5">
                            <span class="w-[72px] shrink-0 font-serif text-[32px] leading-none {{ $isBookable ? 'text-roast-text' : 'text-roast-muted/60' }}">{{ $startsAt->format('H:i') }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-base {{ $isBookable ? 'text-roast-text' : 'text-roast-muted/60' }}">{{ $session->shared_topic }}</p>
                                <p class="mt-1 text-label text-roast-muted">until {{ $endsAt->format('H:i') }} · {{ $statusLabel }} · with {{ $session->brewer_name }}</p>
                            </div>
                            @if ($isBookable)
                                <x-site.button :href="route('site.reservations.seats', $session)" variant="outline-light">Reserve</x-site.button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    @endif
</div>