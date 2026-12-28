@php
    $timezone = 'Asia/Jakarta';
    $today = \Illuminate\Support\Carbon::today($timezone);
    $todayStr = $today->toDateString();
    $isoToday = $today->dayOfWeekIso;

    // Ambil jadwal sesi Omakase mulai hari ini ke depan (dikelompokkan per tanggal, maksimal 4 tanggal terdekat)
    $upcomingSessionsByDate = \App\Models\OmakaseSession::query()
        ->whereDate('date', '>=', $todayStr)
        ->orderBy('date')
        ->orderBy('start_time')
        ->get()
        ->groupBy(fn ($item) => \Illuminate\Support\Carbon::parse($item->date)->toDateString())
        ->take(4);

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
@endphp

<div class="mx-auto max-w-[1392px] space-y-10">
    {{-- Header Section Jadwal --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="max-w-2xl">
            <p class="text-overline font-bold uppercase tracking-widest text-ink-secondary">
                Jadwal &amp; Sesi &middot; Sabtu &amp; Minggu
            </p>
            <h2 class="mt-3 font-display text-3xl sm:text-4xl font-light tracking-tight text-ink">
                Sesi Omakase Mendatang
            </h2>
            <p class="mt-3 text-sm sm:text-base font-light text-ink-secondary">
                Tiga kursi bar eksklusif (B1&ndash;B3) per batch berdurasi 75 menit bersama brewer kami. Pilih tanggal dan slot waktu yang tersedia sebelum melakukan reservasi.
            </p>
        </div>

        {{-- Info Ringkas Jam Daily Café Hari Ini --}}
        <div class="rounded-[20px] border border-line bg-surface px-5 py-4 flex items-center justify-between sm:justify-start gap-4 shrink-0">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-secondary">
                    Daily café hari ini ({{ $today->locale('id')->translatedFormat('l') }})
                </p>
                <p class="mt-0.5 text-sm font-semibold {{ $cafeTodayClosed ? 'text-red-700' : 'text-ink' }}">
                    {{ $cafeTodayLabel }}
                </p>
            </div>
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $cafeTodayClosed ? 'bg-red-600 text-white' : 'bg-emerald-700 text-white' }}">
                {{ $cafeTodayClosed ? 'Tutup' : 'Buka' }}
            </span>
        </div>
    </div>

    {{-- Grid Kartu Tanggal & Batch Sesi Omakase --}}
    @if ($upcomingSessionsByDate->isEmpty())
        <div class="rounded-[24px] border border-line bg-surface p-10 text-center space-y-2">
            <p class="font-display text-xl font-normal text-ink">
                Belum ada jadwal sesi Omakase terbuka
            </p>
            <p class="text-sm text-ink-secondary max-w-md mx-auto">
                Jadwal batch akhir pekan berikutnya sedang disusun oleh tim brewer kami. Silakan kunjungi kembali halaman ini dalam waktu dekat.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
            @foreach ($upcomingSessionsByDate as $dateStr => $daySessions)
                @php
                    $dateObj = \Illuminate\Support\Carbon::parse($dateStr, $timezone);
                @endphp

                <article class="rounded-[24px] border border-line bg-surface p-6 flex flex-col justify-between gap-5 transition hover:border-espresso/60">
                    <div class="space-y-4">
                        {{-- Header Tanggal --}}
                        <div class="flex items-baseline justify-between gap-2 border-b border-line pb-3.5">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-ink-secondary">
                                    {{ $dateObj->locale('id')->translatedFormat('l') }}
                                </p>
                                <h3 class="mt-0.5 font-display text-2xl font-normal text-ink">
                                    {{ $dateObj->locale('id')->translatedFormat('d M Y') }}
                                </h3>
                            </div>

                            <span class="rounded-full bg-sunken px-2.5 py-1 text-[11px] font-medium text-ink-secondary">
                                {{ $daySessions->count() }} batch
                            </span>
                        </div>

                        {{-- Daftar Slot Batch pada Tanggal Tersebut --}}
                        <div class="space-y-3">
                            @foreach ($daySessions as $session)
                                @php
                                    $slotTime = substr((string) $session->start_time, 0, 5);
                                    $remaining = $session->seatsLeft();
                                    $isClosed = (bool) $session->is_closed;
                                    $isFull = ! $isClosed && $remaining === 0;
                                    $isBookable = ! $isClosed && ! $isFull;

                                    $queryParams = [
                                        'session_id' => $session->id,
                                        'date' => $dateStr,
                                        'time' => $slotTime,
                                    ];

                                    $reservationUrl = \Illuminate\Support\Facades\Route::has('site.reservations.omakase')
                                        ? route('site.reservations.omakase', $queryParams)
                                        : (\Illuminate\Support\Facades\Route::has('site.reservations.create')
                                            ? route('site.reservations.create', array_merge(['service' => 'omakase'], $queryParams))
                                            : url('/reservations/omakase?' . http_build_query($queryParams)));
                                @endphp

                                <div class="rounded-2xl border {{ $isClosed ? 'border-red-200 bg-red-50/40' : ($isFull ? 'border-line bg-page opacity-75' : 'border-line bg-page') }} p-4 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-semibold {{ $isClosed || $isFull ? 'text-ink-secondary line-through' : 'text-ink' }}">
                                            {{ $slotTime }} WIB
                                        </span>

                                        @if ($isClosed)
                                            <span class="rounded-full bg-red-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                                Ditutup
                                            </span>
                                        @elseif ($isFull)
                                            <span class="rounded-full bg-stone-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                                Penuh
                                            </span>
                                        @else
                                            <span class="rounded-full bg-emerald-700 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                                {{ $remaining }} kursi tersisa
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-sm font-medium {{ $isClosed || $isFull ? 'text-ink-secondary' : 'text-ink' }} leading-snug">
                                        {{ $session->shared_topic }}
                                    </p>

                                    <p class="text-xs text-ink-secondary">
                                        Brewer: {{ $session->brewer_name }} &middot; {{ $session->duration_minutes ?? 75 }} menit
                                    </p>

                                    @if ($isBookable)
                                        <div class="pt-1">
                                            <a
                                                href="{{ $reservationUrl }}"
                                                class="inline-flex w-full items-center justify-center rounded-full bg-espresso px-4 py-2 text-xs font-medium text-ink-inverse transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-espresso"
                                            >
                                                Pesan sesi ini
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Footer Kartu --}}
                    <div class="pt-3 border-t border-line/70 flex items-center justify-between text-xs text-ink-secondary">
                        <span>Rp125.000 / kursi</span>
                        <span>Kursi B1&ndash;B3</span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>