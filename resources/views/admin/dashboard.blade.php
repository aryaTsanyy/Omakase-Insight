{{-- Dashboard admin --}}
@use('App\Models\Reservation')
@php
    $rupiah = Reservation::rupiah(...);
    $short = fn(int $amount): string => $amount >= 1000
        ? rtrim(rtrim(number_format($amount / 1000, 1, ',', '.'), '0'), ',') . 'rb'
        : (string) $amount;
    $card = 'rounded-[20px] border border-line-strong bg-surface p-4';
    $maxIncome = max(1, $income['days']->max('amount'));
    $barHeight = fn (int $amount): float => round(100 * $amount / $maxIncome, 2);
    $incomeChange = $income['previous'] > 0 ? (int) round(100 * ($income['total'] - $income['previous']) / $income['previous']) : null;
    $incomeTrend = match (true) {
        $incomeChange === null => 'Belum ada data sebelumnya',
        $incomeChange === 0 => 'Sama dengan 7 hari sebelumnya',
        default => ($incomeChange > 0 ? 'Naik ' : 'Turun ').abs($incomeChange).'% dari 7 hari sebelumnya',
    };

    // Donut "Komposisi kursi": keliling lingkaran r=54 dibagi per status.
    $circumference = 2 * M_PI * 54;
    $segments = [
        ['label' => 'Terisi', 'count' => $composition['booked'], 'color' => '#DED2C7'],
        ['label' => 'Ditahan', 'count' => $composition['held'], 'color' => '#2B231F'],
        ['label' => 'Kosong', 'count' => $composition['empty'], 'color' => '#B89C86'],
    ];
    $offset = 0;

    $nextTime = $nextSession ? $nextSession['starts_at']->format('H:i') : null;
    $modes = ['reservasi' => 'Reservasi', 'pembayaran' => 'Pembayaran', 'checkin' => 'Check-in', 'sesi' => 'Sesi'];
    $legends = [
        'reservasi' => [['success', 'Lunas / Daily café'], ['danger', 'Belum lunas'], ['dark', 'Ditahan']],
        'pembayaran' => [['success', 'Lunas'], ['danger', 'Ada sisa'], ['dark', 'Bayar di tempat (tanpa DP)']],
        'checkin' => [['success', 'Sudah hadir'], ['dark', 'Belum hadir'], ['danger', $nextTime ? 'Sesi berikutnya '.$nextTime : 'Sesi Omakase']],
        'sesi' => array_values(array_filter([
            ['dark', 'Jam datang tamu'],
            ['danger', $nextTime ? 'Sesi terdekat '.$nextTime : 'Sesi Omakase'],
            $nextSession ? ['success', 'Slot Omakase: '.implode(' · ', $nextSession['slots'])] : null,
        ])),
    ];
    $dot = ['success' => 'bg-success', 'danger' => 'bg-danger', 'dark' => 'bg-seat-selected'];
@endphp

<x-admin-layout group="dashboard" page="Room Map" title="Dashboard">
    {{-- Pengingat --}}
    <x-slot:actions>
        <a href="{{ route('admin.check-in.index') }}" data-check-in title="Check-in tamu (tombol C)"
            class="flex h-11 items-center gap-2 rounded-[22px] bg-espresso px-4 text-label font-medium text-ink-inverse shadow-glass transition hover:opacity-90 active:scale-[0.98]">
            <span class="icon-mask" style="--icon: url('{{ asset('images/icons/check-in.svg') }}')" aria-hidden="true"></span>
            Check-in
            <kbd class="hidden rounded-md border border-ink-inverse/30 px-1.5 font-sans text-[10px] leading-4 lg:inline" aria-hidden="true">C</kbd>
        </a>
        <div class="relative" x-data="{ open: false, hidden: [] }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="reminder-panel"
                class="glass flex h-11 items-center gap-2 rounded-[22px] px-4 text-label text-ink-secondary">
                <span @class(['size-2 rounded-full', 'bg-danger' => $reminders !== [], 'bg-line' => $reminders === []]) aria-hidden="true"></span>
                Pengingat
                <span class="font-medium text-ink" x-text="{{ count($reminders) }} - hidden.length">{{ count($reminders) }}</span>
            </button>
            <div id="reminder-panel" x-show="open" x-cloak x-transition:enter="transition ease-soft duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition ease-soft duration-200" x-transition:leave-end="opacity-0 -translate-y-1"
                class="absolute right-0 z-40 mt-2 w-[min(360px,calc(100vw-3rem))] rounded-[20px] border border-line bg-surface p-4 shadow-glass-lg" data-motion>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-display text-title font-medium text-ink">Pengingat</p>
                    <p class="text-caption text-ink-secondary"><span x-text="{{ count($reminders) }} - hidden.length">{{ count($reminders) }}</span> perlu tindakan</p>
                </div>
                @forelse ($reminders as $reminder)
                    <div x-show="! hidden.includes(@js($reminder['key']))" x-transition.opacity class="mt-3 flex flex-col gap-2 rounded-[14px] border border-line bg-sunken p-3">
                        <p class="flex items-center gap-2 text-label font-medium text-ink"><span class="size-2 rounded-full bg-danger" aria-hidden="true"></span>{{ $reminder['title'] }}</p>
                        <p class="text-caption text-ink-secondary">{{ $reminder['text'] }}</p>
                        <div class="flex gap-2">
                            @if ($reminder['url'])
                                <a href="{{ $reminder['url'] }}" class="rounded-xl bg-espresso px-3 py-2 text-label font-medium text-ink-inverse transition hover:opacity-90">{{ $reminder['action'] }}</a>
                            @endif
                            <button type="button" @click="hidden.push(@js($reminder['key']))" class="rounded-xl border border-espresso px-3 py-2 text-label text-ink transition hover:bg-surface">Nanti</button>
                        </div>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-ink-secondary">Tidak ada yang perlu ditindaklanjuti.</p>
                @endforelse
            </div>
        </div>
    </x-slot:actions>

    @if (session('success'))
        <x-admin.flash :message="session('success')" class="mb-4" />
    @endif

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_296px]">
        <div class="flex min-w-0 flex-col gap-4" x-data="{ mode: 'reservasi' }">
            {{-- Chip mode Room Map + status pills --}}
            <div class="flex flex-wrap gap-2">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Mode label kursi di Room Map">
                    @foreach ($modes as $key => $modeLabel)
                        <button type="button" @click="mode = '{{ $key }}'" :aria-pressed="(mode === '{{ $key }}').toString()"
                            :class="mode === '{{ $key }}' ? 'border-espresso bg-espresso text-ink-inverse' : 'border-line bg-surface text-ink hover:bg-sunken'"
                            class="rounded-2xl border px-[14px] py-[7px] text-label font-medium transition duration-200 ease-soft">{{ $modeLabel }}</button>
                    @endforeach
                </div>
                <p
                    class="flex items-center gap-2 rounded-2xl border border-line bg-surface px-[14px] py-[7px] text-label text-ink-secondary shadow-glass">
                    <span class="size-2 rounded-full bg-ink-secondary" aria-hidden="true"></span>
                    Sesi terdekat
                    @if ($nextSession)
                        <span class="font-medium text-ink">
                            {{ $nextSession['starts_at']->isToday() ? '' : $nextSession['starts_at']->locale('id')->translatedFormat('D j M') . ' ·' }}
                            {{ $nextSession['starts_at']->format('H:i') }} · {{ $nextSession['taken'] }} dari
                            {{ $nextSession['session']->capacity }} kursi
                        </span>
                    @else
                        <span class="font-medium text-ink">belum ada</span>
                    @endif
                </p>
                <a href="{{ route('admin.payments.index') }}" data-live="invoice"
                    class="flex items-center gap-2 rounded-2xl border border-line bg-surface px-[14px] py-[7px] text-label text-ink-secondary shadow-glass transition hover:bg-sunken">
                    <span @class([
                        'size-2 rounded-full',
                        'bg-danger' => $unpaid['count'] > 0,
                        'bg-line' => $unpaid['count'] === 0,
                    ]) aria-hidden="true"></span>
                    Invoice belum lunas
                    <span class="font-medium text-ink">{{ $unpaid['count'] }} · {{ $rupiah($unpaid['amount']) }}</span>
                </a>
            </div>

            {{-- Room Map 3D, baca-saja --}}
            <section class="rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass"
                aria-labelledby="room-map-title">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="room-map-title" class="font-display text-title font-medium text-ink">Room Map</h2>
                    <p class="rounded-full border border-line bg-page px-3 py-1 text-caption text-ink-secondary">
                        @if ($nextSession)
                            Sesi Omakase
                            {{ $nextSession['starts_at']->isToday() ? 'hari ini' : $nextSession['starts_at']->locale('id')->translatedFormat('D, j M') }}
                            · {{ $nextSession['starts_at']->format('H:i') }}
                        @else
                            Belum ada sesi Omakase terjadwal
                        @endif
                        · Meja bersama: sekarang
                    </p>
                </div>
                <x-room-map class="mt-4" :url="route('admin.seats.status')" data-view="reservasi" x-bind:data-view="mode" />

                {{-- Legenda per mode --}}
                <div class="mt-3 grid">
                    @foreach ($legends as $key => $items)
                        <ul x-show="mode === '{{ $key }}'" @if (! $loop->first) x-cloak @endif
                            x-transition:enter="transition-opacity ease-soft duration-300" x-transition:enter-start="opacity-0"
                            class="col-start-1 row-start-1 flex flex-wrap items-center gap-x-5 gap-y-1 text-caption text-ink-secondary" data-motion
                            aria-label="Legenda {{ $modes[$key] }}">
                            @foreach ($items as [$tone, $text])
                                <li class="flex items-center gap-1.5"><span class="size-2 rounded-full {{ $dot[$tone] }}" aria-hidden="true"></span>{{ $text }}</li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </section>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                {{-- Komposisi kursi --}}
                <section class="{{ $card }} flex flex-col" data-live="composition" aria-labelledby="composition-title">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="composition-title" class="font-display text-title font-medium text-ink">Komposisi kursi
                        </h2>
                        <p class="text-caption text-ink-secondary">{{ $composition['total'] }} kursi · sekarang</p>
                    </div>
                    <div class="my-auto flex items-center gap-8 pt-4">
                        <div class="relative size-[132px] shrink-0">
                            <svg viewBox="0 0 132 132" class="size-full -rotate-90" aria-hidden="true">
                                <circle cx="66" cy="66" r="54" fill="none" stroke="#EEE8E1"
                                    stroke-width="22" />
                                @foreach ($segments as $segment)
                                    @if ($segment['count'] > 0 && $composition['total'] > 0)
                                        @php($length = ($circumference * $segment['count']) / $composition['total'])
                                        <circle cx="66" cy="66" r="54" fill="none"
                                            stroke="{{ $segment['color'] }}" stroke-width="22"
                                            stroke-dasharray="{{ $length }} {{ $circumference }}"
                                            stroke-dashoffset="{{ -$offset }}" />
                                        @php($offset += $length)
                                    @endif
                                @endforeach
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span
                                    class="font-serif text-[44px] italic leading-none text-ink">{{ $composition['total'] }}</span>
                                <span class="text-caption text-ink-secondary">kursi</span>
                            </div>
                        </div>
                        <dl class="flex flex-1 flex-col gap-4">
                            @foreach ($segments as $segment)
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <dt class="flex items-center gap-2 text-ink-secondary"><span
                                            class="size-3 rounded-full"
                                            style="background: {{ $segment['color'] }}"></span>{{ $segment['label'] }}
                                    </dt>
                                    <dd class="font-medium text-ink">{{ $segment['count'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </section>

                {{-- Omzet 7 hari terakhir: DP + pelunasan, menurut tanggal sesi --}}
                <section class="{{ $card }}" data-live="income" aria-labelledby="income-title">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="income-title" class="font-display text-title font-medium text-ink">Omzet</h2>
                        <p class="text-caption text-ink-secondary">7 hari terakhir</p>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <dt class="text-caption text-ink-secondary">Total</dt>
                            <dd class="whitespace-nowrap font-serif text-[26px] italic leading-tight text-ink xl:text-[32px]">{{ $rupiah($income['total']) }}</dd>
                            <dd class="text-caption text-ink-secondary">{{ $incomeTrend }}</dd>
                        </div>
                        <div class="border-l border-line pl-3">
                            <dt class="flex items-center gap-2 text-caption text-ink-secondary">
                                Rata-rata
                                <span class="w-5 border-t-[1.5px] border-dashed border-ink" aria-hidden="true"></span>
                            </dt>
                            <dd class="whitespace-nowrap font-serif text-[26px] italic leading-tight text-ink xl:text-[32px]">{{ $rupiah($income['average']) }}</dd>
                            <dd class="text-caption text-ink-secondary">per hari sesi · {{ $income['session_days'] }} hari</dd>
                        </div>
                    </dl>

                    @if ($income['session_days'] === 0)
                        <p class="mt-6 text-sm text-ink-secondary">Tidak ada sesi Omakase dalam 7 hari terakhir.</p>
                    @else
                        <div class="relative mt-12">
                            <ol class="grid grid-cols-7">
                                @foreach ($income['days'] as $day)
                                    @php($isToday = $day['date']->isToday())
                                    <li tabindex="0" @class(['group relative rounded-lg text-center text-caption transition hover:bg-sunken focus:outline-none focus-visible:bg-sunken', 'bg-sunken/60' => $isToday])>
                                        <div class="relative flex h-24 items-end justify-center border-b border-line" aria-hidden="true">
                                            @if ($day['amount'] > 0)
                                                <span class="flex w-6 flex-col-reverse gap-0.5 overflow-hidden rounded-t" style="height: {{ $barHeight($day['amount']) }}%">
                                                    <span class="bg-espresso" style="flex: {{ $day['dp'] }} 0 0"></span>
                                                    @if ($day['amount'] > $day['dp'])
                                                        <span class="bg-ink-disabled" style="flex: {{ $day['amount'] - $day['dp'] }} 0 0"></span>
                                                    @endif
                                                </span>
                                                <span class="absolute left-1/2 z-10 mb-1 -translate-x-1/2 whitespace-nowrap rounded bg-surface px-1 text-[11px] font-medium leading-4 text-ink transition group-hover:bg-sunken group-focus-visible:bg-sunken" style="bottom: {{ $barHeight($day['amount']) }}%">{{ $short($day['amount']) }}</span>
                                            @else
                                                <span class="mb-1 text-ink-disabled">{{ $day['has_session'] ? '0' : '–' }}</span>
                                            @endif
                                        </div>
                                        <span @class(['block py-1.5 leading-4', 'font-medium text-ink' => $isToday, 'text-ink-secondary' => ! $isToday])>
                                            {{ $day['date']->locale('id')->translatedFormat('D') }}<br>{{ $day['date']->day }}
                                        </span>
                                        <span @class([
                                            'pointer-events-none absolute bottom-full z-20 mb-1 w-max translate-y-1 rounded-xl bg-inverse px-3 py-2 text-left text-ink-inverse opacity-0 shadow-glass-lg transition group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100',
                                            'left-0' => $loop->index < 2,
                                            'left-1/2 -translate-x-1/2' => $loop->index >= 2 && $loop->remaining >= 2,
                                            'right-0' => $loop->remaining < 2,
                                        ])>
                                            <span class="block">{{ $day['date']->locale('id')->translatedFormat('l, j F') }}{{ $isToday ? ' · hari ini' : '' }}</span>
                                            <span class="block font-medium">{{ $day['has_session'] ? $rupiah($day['amount']).' · '.$day['reservations'].' reservasi' : 'Tidak ada sesi Omakase' }}</span>
                                            @if ($day['amount'] > 0)
                                                <span class="block">DP {{ $short($day['dp']) }} + pelunasan {{ $short($day['amount'] - $day['dp']) }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                            <div class="pointer-events-none absolute inset-x-0 top-0 h-24" aria-hidden="true">
                                <span class="absolute inset-x-0 border-t-[1.5px] border-dashed border-ink/60" style="bottom: {{ $barHeight($income['average']) }}%"></span>
                            </div>
                        </div>
                        <ul class="mt-2 flex gap-4 text-caption text-ink-secondary" aria-label="Legenda omzet">
                            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-espresso" aria-hidden="true"></span>DP</li>
                            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-ink-disabled" aria-hidden="true"></span>Pelunasan di tempat</li>
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        <aside class="flex flex-col gap-4">
            {{-- Ringkasan hari ini --}}
            <section class="{{ $card }}" data-live="today" aria-labelledby="today-title">
                <div class="flex items-start justify-between gap-2">
                    <h1 id="today-title" class="font-display text-[22px] font-medium leading-tight text-ink">Ringkasan
                        hari ini</h1>
                    <span class="shrink-0 rounded-lg bg-sunken px-2 py-1 text-caption text-ink-secondary">Hari
                        ini</span>
                </div>
                <p class="mt-3 text-caption text-ink-secondary">{{ now()->locale('id')->translatedFormat('l, j F') }} ·
                    Omzet masuk</p>
                <p class="font-serif text-[52px] italic leading-tight text-ink">{{ $rupiah($summary['income']) }}</p>
                <dl class="mt-3 flex flex-col gap-2.5 border-t border-line pt-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">DP via QRIS (simulasi)</dt>
                        <dd class="font-medium text-ink">{{ $rupiah($summary['dp']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">Pelunasan di tempat</dt>
                        <dd class="font-medium text-ink">{{ $rupiah($summary['income'] - $summary['dp']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">Belum lunas</dt>
                        <dd class="font-medium text-ink">{{ $rupiah($summary['remaining']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">Total potensi</dt>
                        <dd class="font-medium text-ink">{{ $rupiah($summary['potential']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">Kursi Omakase terisi</dt>
                        <dd class="font-medium text-ink">
                            {{ $summary['has_session'] ? $summary['seats_taken'] . ' dari ' . $summary['seats_capacity'] : 'Tidak ada sesi' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">Reservasi</dt>
                        <dd class="font-medium text-ink">{{ $summary['reservations'] }} <span
                                class="font-normal text-ink-secondary">({{ $summary['omakase'] }} Omakase,
                                {{ $summary['cafe'] }} café)</span></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-secondary">Sudah check-in</dt>
                        <dd class="font-medium text-ink">{{ $summary['present'] }} dari {{ $summary['reservations'] }}
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Reservasi terdekat --}}
            <section class="{{ $card }}" data-live="upcoming" aria-labelledby="upcoming-title">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="upcoming-title" class="font-display text-title font-medium text-ink">Reservasi terdekat</h2>
                    <a href="{{ route('admin.reservations.index') }}"
                        class="text-caption text-ink-secondary underline underline-offset-2 hover:text-ink">Semua</a>
                </div>
                @forelse ($upcoming as $reservation)
                    @php([$statusLabel, $tone] = $reservation->adminStatus())
                    <a href="{{ route('admin.reservations.show', $reservation->code) }}"
                        class="-mx-2 mt-2 flex items-center justify-between gap-3 rounded-xl px-2 py-1.5 transition hover:bg-sunken">
                        <span class="min-w-0">
                            <span
                                class="block truncate text-label font-medium text-ink">{{ $reservation->seatCodes() ?: '—' }}
                                · {{ $reservation->guest?->name ?? 'Tamu' }}</span>
                            <span class="block text-caption text-ink-secondary">
                                {{ $reservation->date->isToday() ? 'Hari ini' : $reservation->date->locale('id')->translatedFormat('D j M') }},
                                {{ substr($reservation->start_time, 0, 5) }}
                                ·
                                {{ $reservation->service_type === Reservation::SERVICE_OMAKASE ? 'Omakase' : 'Café' }}
                            </span>
                        </span>
                        <x-admin.status-badge :tone="$reservation->attendance === 'present' ? 'outline' : $tone"
                            class="shrink-0 px-2 py-0.5">{{ $reservation->attendance === 'present' ? 'Hadir' : $statusLabel }}</x-admin.status-badge>
                    </a>
                @empty
                    <p class="mt-3 text-sm text-ink-secondary">Belum ada reservasi yang akan datang.</p>
                @endforelse
            </section>

            {{-- Aktivitas terbaru --}}
            <section class="{{ $card }}" data-live="activity" aria-labelledby="activity-title">
                <h2 id="activity-title" class="font-display text-title font-medium text-ink">Aktivitas terbaru</h2>
                @if ($activity->isEmpty())
                    <p class="mt-3 text-sm text-ink-secondary">Belum ada aktivitas.</p>
                @else
                    <ol class="mt-3 flex flex-col gap-2.5">
                        @foreach ($activity as $item)
                            <li class="flex gap-3 text-sm">
                                <time datetime="{{ $item['at']->toIso8601String() }}"
                                    class="w-12 shrink-0 text-caption leading-5 text-ink-secondary">{{ $item['at']->isToday() ? $item['at']->format('H:i') : $item['at']->locale('id')->translatedFormat('j M') }}</time>
                                <span class="text-ink">{{ $item['text'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </aside>
    </div>
</x-admin-layout>
