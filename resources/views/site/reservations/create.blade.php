{{--
    Wizard 01 · Visit & Schedule (Figma: "Non-member / 01 Visit & Schedule", node 2:2485).
    Pilih hari (link ke ?date=...), pilih batch (Alpine), lalu "Continue to take a seat".
--}}
@use('Illuminate\Support\Carbon')
@php
    $cafeUrl = \Illuminate\Support\Facades\Route::has('site.reservations.cafe') ? route('site.reservations.cafe') : null;
    $weeks = collect(Carbon::parse($month)->startOfWeek(Carbon::SUNDAY)->daysUntil($month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY)))->chunk(7);
    $batchNames = ['10:00:00' => 'Morning', '12:30:00' => 'Noon', '15:00:00' => 'Afternoon'];
    $batches = $daySessions->values()->map(fn ($session, $index) => [
        'id' => $session->id,
        'url' => route('site.reservations.seats', $session),
        'time' => substr($session->start_time, 0, 5),
        'seatsLeft' => $session->seatsLeft(),
    ]);
    $firstOpen = $batches->firstWhere('seatsLeft', '>', 0);
@endphp

<x-site-layout title="Reservasi Omakase" :wizard="true">
    <div
        class="mx-auto flex max-w-[1440px] flex-col gap-8 px-4 pb-32 pt-8 lg:px-12"
        x-data="{
            batches: @js($batches),
            selected: @js($firstOpen['id'] ?? null),
            get current() { return this.batches.find(b => b.id === this.selected) },
        }"
    >
        @include('site.reservations._steps', ['current' => 1])

        <div class="flex flex-col gap-10 lg:flex-row lg:items-start lg:gap-16">
            {{-- Aside (Figma: Aside / Background+Shadow) --}}
            <aside class="flex w-full flex-col gap-8 rounded-[40px] bg-sunken p-8 drop-shadow-[0_1px_1px_rgba(0,0,0,0.05)] sm:p-10 lg:sticky lg:top-24 lg:w-[372px] lg:shrink-0">
                <div class="flex flex-col gap-8">
                    <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/60">Your reservation</p>
                    <h2 class="font-serif text-[48px] leading-[1.15] text-roast lg:text-[64px] lg:leading-[74px]">Omakase session</h2>
                </div>

                <div class="flex justify-center py-6" aria-hidden="true">
                    <div class="flex size-24 items-center justify-center opacity-80">
                        <div class="relative h-12 w-16 rounded-b-xl border-2 border-roast">
                            <div class="absolute -right-4 top-2 h-6 w-4 rounded-r-lg border-y-2 border-r-2 border-roast"></div>
                            <div class="absolute -top-4 left-1/2 flex -translate-x-1/2 items-start gap-1">
                                <span class="h-3 w-1 rounded-full bg-roast/20"></span>
                                <span class="mt-1 h-3 w-1 rounded-full bg-roast/20"></span>
                                <span class="h-3 w-1 rounded-full bg-roast/20"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <dl class="flex flex-col gap-6">
                    <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                        <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Date</dt>
                        <dd class="text-base font-medium text-roast">{{ $selectedDate ? Carbon::parse($selectedDate)->locale('id')->translatedFormat('D, j M') : '—' }}</dd>
                    </div>
                    <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                        <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Time</dt>
                        <dd class="text-base font-medium text-roast" x-text="current ? current.time + ' WIB' : '—'">—</dd>
                    </div>
                    <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                        <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Seat</dt>
                        <dd class="text-base font-medium text-roast">—</dd>
                    </div>
                    <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                        <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Guests</dt>
                        <dd class="text-base font-medium text-roast">1</dd>
                    </div>
                </dl>

                <div class="flex flex-col gap-1 pt-4">
                    <p class="text-[10px] font-bold uppercase leading-[15px] tracking-[1px] text-ink/40">Total</p>
                    <p class="font-serif text-[30px] leading-9 text-roast">Rp 125.000</p>
                    <p class="text-caption text-ink/60">Per kursi. DP 50% lewat QRIS, sisanya di tempat.</p>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col gap-20">
                {{-- Section 01: Choose your visit --}}
                <section class="flex flex-col gap-6">
                    <div>
                        <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/40">Section 01</p>
                        <h1 class="mt-2 font-serif text-[36px] leading-10 text-ink">Choose your visit</h1>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex min-h-[314px] flex-col gap-4 rounded-[32px] border-2 border-roast bg-ink p-8 text-ink-inverse shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]" aria-current="true">
                            <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] opacity-60">Session</p>
                            <img src="{{ asset('images/reservations/icon-omakase.svg') }}" alt="" width="81" height="76" class="h-[76px] w-[81px]">
                            <p class="font-serif text-[30px] leading-9">Omakase session</p>
                            <p class="max-w-[300px] text-sm font-light leading-[22.75px] opacity-80">Three courses and a dessert, poured by the brewer for three guests.</p>
                        </div>

                        @if ($cafeUrl)
                            <a href="{{ $cafeUrl }}" class="flex min-h-[314px] flex-col gap-4 rounded-[32px] border border-ink/10 bg-sunken/40 p-8 transition hover:border-ink/30">
                        @else
                            <div class="flex min-h-[314px] flex-col gap-4 rounded-[32px] border border-ink/10 bg-sunken/40 p-8" title="Reservasi Daily café segera hadir">
                        @endif
                            <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/60">Daily</p>
                            <img src="{{ asset('images/reservations/icon-daily-cafe.svg') }}" alt="" width="120" height="105" class="-my-3 -ml-3 h-[105px] w-[120px]">
                            <p class="font-serif text-[30px] leading-9 text-roast">Daily café</p>
                            <p class="max-w-[300px] text-sm font-light leading-[22.75px] text-roast opacity-70">Duduk di meja bersama: ngobrol, bekerja, atau belajar.</p>
                        @if ($cafeUrl) </a> @else </div> @endif
                    </div>
                </section>

                {{-- Section 02: Pick a day --}}
                <section class="flex flex-col gap-6">
                    <div>
                        <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/40">Section 02</p>
                        <h2 class="mt-2 font-serif text-[36px] leading-10 text-ink">Pick a day</h2>
                    </div>

                    <div class="flex flex-col gap-4 rounded-[40px] border border-line bg-sunken p-4 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 px-2">
                            <div class="flex items-center gap-3">
                                <p class="font-serif text-[32px] leading-[1.15] text-ink">{{ $month->locale('en')->translatedFormat('F Y') }}</p>
                                <a href="{{ route('site.reservations.create', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="flex size-8 items-center justify-center rounded-full border border-line text-ink transition hover:border-line-strong" aria-label="Bulan sebelumnya">‹</a>
                                <a href="{{ route('site.reservations.create', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="flex size-8 items-center justify-center rounded-full border border-line text-ink transition hover:border-line-strong" aria-label="Bulan berikutnya">›</a>
                            </div>
                            <p class="text-caption text-ink-secondary">Sesi Omakase hanya Sabtu dan Minggu</p>
                        </div>

                        <div class="flex flex-col gap-2 sm:gap-4">
                            <div class="flex">
                                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                                    <span class="flex-1 text-center text-overline font-bold uppercase text-ink-secondary">{{ $dayName }}</span>
                                @endforeach
                            </div>

                            @foreach ($weeks as $week)
                                <div class="flex">
                                    @foreach ($week as $day)
                                        @php
                                            $key = $day->toDateString();
                                            $hasSession = $sessionDates->contains($key);
                                            $circle = 'flex size-10 items-center justify-center rounded-full text-sm sm:size-12 sm:text-base';
                                        @endphp
                                        <div class="flex h-10 flex-1 items-center justify-center sm:h-12">
                                            @if (! $day->isSameMonth($month))
                                                {{-- hari di luar bulan ini dikosongkan --}}
                                            @elseif ($key === $selectedDate)
                                                <a href="{{ route('site.reservations.create', ['date' => $key]) }}" class="{{ $circle }} bg-inverse text-ink-inverse" aria-current="date">{{ $day->day }}</a>
                                            @elseif ($hasSession)
                                                <a href="{{ route('site.reservations.create', ['date' => $key]) }}" class="{{ $circle }} border border-line-strong text-ink transition hover:bg-surface">{{ $day->day }}</a>
                                            @else
                                                <span class="{{ $circle }} border border-line text-ink-secondary opacity-45">{{ $day->day }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($sessionDates->isEmpty())
                        <p class="text-sm text-ink-secondary">Belum ada sesi Omakase yang dibuka. Cek lagi nanti, ya.</p>
                    @endif
                </section>

                {{-- Section 03: Pick a batch / duration --}}
                @if ($selectedDate)
                    <section class="flex flex-col gap-6">
                        <div>
                            <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/40">Section 03</p>
                            <h2 class="mt-2 font-serif text-[36px] leading-10 text-ink">Pick a batch / duration</h2>
                        </div>

                        <div class="grid gap-6 md:grid-cols-3" role="radiogroup" aria-label="Pilih batch">
                            @foreach ($daySessions->values() as $session)
                                @php $seatsLeft = $session->seatsLeft(); @endphp
                                <button
                                    type="button"
                                    role="radio"
                                    @disabled($seatsLeft === 0)
                                    @click="selected = {{ $session->id }}"
                                    :aria-checked="(selected === {{ $session->id }}).toString()"
                                    :class="selected === {{ $session->id }}
                                        ? 'border-2 border-ink bg-surface/40 shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]'
                                        : 'border border-ink/10 bg-sunken/40 opacity-60 hover:opacity-80'"
                                    class="relative flex flex-col gap-6 rounded-[40px] p-8 text-left transition disabled:cursor-not-allowed disabled:opacity-40 lg:p-10"
                                >
                                    <span x-show="selected === {{ $session->id }}" x-cloak class="absolute right-6 top-6 flex size-8 items-center justify-center rounded-full bg-ink">
                                        <img src="{{ asset('images/reservations/icon-check.svg') }}" alt="" width="12" height="8" class="h-2 w-3">
                                    </span>

                                    <span class="flex flex-col gap-1">
                                        <span class="text-[10px] font-bold uppercase tracking-[2px] text-ink/40">{{ $batchNames[$session->start_time] ?? 'Batch' }}</span>
                                        <span class="font-serif text-[24px] leading-8 text-ink">{{ substr($session->start_time, 0, 5) }} · Batch {{ $loop->iteration }}</span>
                                    </span>

                                    <span class="h-px w-full bg-roast/10"></span>

                                    <span class="flex flex-col gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-[1.5px] text-ink/40">Shared topic</span>
                                        <span class="text-lg font-medium leading-[29.25px] text-ink">“{{ $session->shared_topic ?? 'Akan diumumkan' }}”</span>
                                    </span>

                                    <span class="mt-auto flex items-center gap-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink/5">
                                            <img src="{{ asset('images/reservations/icon-brewer.svg') }}" alt="" width="14" height="16" class="h-4 w-[14px]">
                                        </span>
                                        <span class="flex flex-col">
                                            <span class="text-[10px] font-bold uppercase tracking-[0.5px] text-ink/40">Your brewer</span>
                                            <span class="text-sm font-medium text-ink">{{ $session->brewer_name ?? '—' }}</span>
                                        </span>
                                    </span>

                                    <span @class(['text-caption', 'text-ink-secondary' => $seatsLeft > 0, 'font-bold text-danger' => $seatsLeft === 0])>
                                        {{ $seatsLeft > 0 ? "Sisa {$seatsLeft} dari {$session->capacity} kursi" : 'Penuh' }}
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <div class="flex flex-col gap-3 opacity-30" aria-hidden="true">
                            <p class="text-[10px] font-bold uppercase tracking-[2px] text-ink/60">Duration (available for other modes)</p>
                            <div class="flex gap-2">
                                @foreach (['1h', '2h', '3h', '4h'] as $duration)
                                    <span class="rounded-full border border-ink/20 px-6 py-2 text-[12px] font-bold text-ink">{{ $duration }}</span>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    <div class="flex justify-end pt-12">
                        <a
                            :href="current ? current.url : null"
                            :aria-disabled="(! current).toString()"
                            :class="current ? 'hover:opacity-90' : 'pointer-events-none opacity-40'"
                            href="{{ $firstOpen['url'] ?? '#' }}"
                            class="flex items-center gap-3 rounded-2xl bg-ink px-10 py-5 text-[12px] font-bold uppercase tracking-[2px] text-ink-inverse transition"
                        >
                            Continue to take a seat
                            <img src="{{ asset('images/reservations/icon-arrow.svg') }}" alt="" width="10" height="10" class="size-2.5">
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-site-layout>
