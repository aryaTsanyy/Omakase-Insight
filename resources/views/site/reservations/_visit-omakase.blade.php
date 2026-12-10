{{--
    Panel Omakase langkah 01 (Figma: "Non-member / 01 Visit & Schedule", node 2:2485). Pilih hari dan batch di tempat
    (Alpine), lalu "Continue to take a seat" ke langkah 02. Kartu Daily café memanggil switchTo('cafe') dari halaman.
    Variabel $omakase dari VisitSchedule::omakase(): month, sessionDates, selectedDate, batchesByDate, dateLabels.
--}}
@php
    $selectedDate = $omakase['selectedDate'];
    $initialBatches = collect($omakase['batchesByDate'][$selectedDate] ?? []);
    $firstOpen = $initialBatches->firstWhere('seatsLeft', '>', 0);
@endphp
<div
    class="flex flex-col gap-8"
    x-data="{
        batchesByDate: @js((object) $omakase['batchesByDate']),
        labels: @js((object) $omakase['dateLabels']),
        date: @js($selectedDate),
        selected: @js($firstOpen['id'] ?? null),
        get batches() { return this.batchesByDate[this.date] ?? [] },
        get current() { return this.batches.find(b => b.id === this.selected) },
        pickDate(date) {
            this.date = date;
            this.selected = this.batches.find(b => b.seatsLeft > 0)?.id ?? null;
            remember('omakase', @js(route('site.reservations.create')) + '?date=' + date);
        },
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

            @include('site.reservations._cup')

            <dl class="flex flex-col gap-6">
                <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                    <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Date</dt>
                    <dd class="text-base font-medium text-roast" x-text="date ? labels[date] : '—'">{{ $omakase['dateLabels'][$selectedDate] ?? '—' }}</dd>
                </div>
                <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                    <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Time</dt>
                    <dd class="text-base font-medium text-roast" x-text="current ? current.time + ' WIB' : '—'">{{ $firstOpen ? $firstOpen['time'].' WIB' : '—' }}</dd>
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

                    <a href="{{ route('site.reservations.cafe') }}" @click.prevent="switchTo('cafe')" class="flex min-h-[314px] flex-col gap-4 rounded-[32px] border border-ink/10 bg-sunken/40 p-8 transition hover:border-ink/30">
                        <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/60">Daily</p>
                        <img src="{{ asset('images/reservations/icon-daily-cafe.svg') }}" alt="" width="120" height="105" class="-my-3 -ml-3 h-[105px] w-[120px]">
                        <p class="font-serif text-[30px] leading-9 text-roast">Daily café</p>
                        <p class="max-w-[300px] text-sm font-light leading-[22.75px] text-roast opacity-70">Duduk di meja bersama: ngobrol, bekerja, atau belajar.</p>
                    </a>
                </div>
            </section>

            {{-- Section 02: Pick a day --}}
            <section class="flex flex-col gap-6">
                <div>
                    <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/40">Section 02</p>
                    <h2 class="mt-2 font-serif text-[36px] leading-10 text-ink">Pick a day</h2>
                </div>

                @include('site.reservations._calendar', [
                    'month' => $omakase['month'],
                    'route' => 'site.reservations.create',
                    'dates' => $omakase['sessionDates'],
                    'selectedDate' => $selectedDate,
                    'caption' => 'Sesi Omakase hanya Sabtu dan Minggu',
                ])

                @if ($omakase['sessionDates']->isEmpty())
                    <p class="text-sm text-ink-secondary">Belum ada sesi Omakase yang dibuka di bulan ini. Coba bulan berikutnya.</p>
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
                        <template x-for="batch in batches" :key="batch.id">
                            <button
                                type="button"
                                role="radio"
                                :disabled="batch.seatsLeft === 0"
                                @click="selected = batch.id"
                                :aria-checked="(selected === batch.id).toString()"
                                :class="selected === batch.id
                                    ? 'border-2 border-ink bg-surface/40 shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]'
                                    : 'border border-ink/10 bg-sunken/40 opacity-60 hover:opacity-80'"
                                class="relative flex flex-col gap-6 rounded-[40px] p-8 text-left transition disabled:cursor-not-allowed disabled:opacity-40 lg:p-10"
                            >
                                <span x-show="selected === batch.id" class="absolute right-6 top-6 flex size-8 items-center justify-center rounded-full bg-ink">
                                    <img src="{{ asset('images/reservations/icon-check.svg') }}" alt="" width="12" height="8" class="h-2 w-3">
                                </span>

                                <span class="flex flex-col gap-1">
                                    <span class="text-[10px] font-bold uppercase tracking-[2px] text-ink/40" x-text="batch.name"></span>
                                    <span class="font-serif text-[24px] leading-8 text-ink" x-text="batch.time + ' · Batch ' + batch.batch"></span>
                                </span>

                                <span class="h-px w-full bg-roast/10"></span>

                                <span class="flex flex-col gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-[1.5px] text-ink/40">Shared topic</span>
                                    <span class="text-lg font-medium leading-[29.25px] text-ink" x-text="'“' + batch.topic + '”'"></span>
                                </span>

                                <span class="mt-auto flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink/5">
                                        <img src="{{ asset('images/reservations/icon-brewer.svg') }}" alt="" width="14" height="16" class="h-4 w-[14px]">
                                    </span>
                                    <span class="flex flex-col">
                                        <span class="text-[10px] font-bold uppercase tracking-[0.5px] text-ink/40">Your brewer</span>
                                        <span class="text-sm font-medium text-ink" x-text="batch.brewer"></span>
                                    </span>
                                </span>

                                <span
                                    class="text-caption"
                                    :class="batch.seatsLeft > 0 ? 'text-ink-secondary' : 'font-bold text-danger'"
                                    x-text="batch.seatsLeft > 0 ? 'Sisa ' + batch.seatsLeft + ' dari ' + batch.capacity + ' kursi' : 'Penuh'"
                                ></span>
                            </button>
                        </template>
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
