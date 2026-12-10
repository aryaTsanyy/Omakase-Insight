{{--
    Panel Daily café langkah 01 (Figma: "Non-member / 01 Visit & Schedule (Daily café)", node 2:2989; versi member
    208:1553 sama). Pilih hari buka café, jam mulai + durasi 1–4 jam di tempat (Alpine), lalu "Continue to take a seat"
    (GET ke langkah 02). Kartu Omakase memanggil switchTo('omakase') dari halaman.
    Pilihan "Jam mulai" tidak ada di Figma (Figma hanya durasi); ditambahkan karena PRD meminta jam mulai + durasi.
    Variabel $cafe dari VisitSchedule::cafe(): month, openDates, selectedDate, startTimesByDate, dateLabels,
    selectedStart, selectedHours, hoursCaption.
--}}
@php
    $selectedDate = $cafe['selectedDate'];
    $startTimes = $cafe['startTimesByDate'][$selectedDate] ?? [];
    $initialStart = collect($startTimes)->firstWhere('time', $cafe['selectedStart']) ?? ($startTimes[0] ?? null);
    $initialHours = $initialStart ? max(1, min($cafe['selectedHours'] ?: 2, $initialStart['maxHours'])) : 2;
    $initialEnd = $initialStart ? \Illuminate\Support\Carbon::parse($initialStart['time'])->addHours($initialHours)->format('H:i') : null;
    $pill = 'rounded-full border px-6 py-2 text-[12px] font-bold transition disabled:cursor-not-allowed disabled:opacity-30';
@endphp
<div
    class="flex flex-col gap-8"
    x-data="{
        startsByDate: @js((object) $cafe['startTimesByDate']),
        labels: @js((object) $cafe['dateLabels']),
        date: @js($selectedDate),
        start: @js($initialStart['time'] ?? null),
        hours: {{ $initialHours }},
        get starts() { return this.startsByDate[this.date] ?? [] },
        get maxHours() { const slot = this.starts.find(s => s.time === this.start); return slot ? slot.maxHours : 0 },
        pickStart(time) { this.start = time; if (this.hours > this.maxHours) { this.hours = this.maxHours } },
        pickDate(date) {
            this.date = date;
            this.pickStart(this.starts.some(s => s.time === this.start) ? this.start : (this.starts[0]?.time ?? null));
            remember('cafe', @js(route('site.reservations.cafe')) + '?date=' + date);
        },
        get end() {
            if (! this.start) return null;
            const [h, m] = this.start.split(':').map(Number);
            return String(h + this.hours).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        },
    }"
>
    @include('site.reservations._steps', ['current' => 1, 'flow' => 'cafe'])

    <div class="flex flex-col gap-10 lg:flex-row lg:items-start lg:gap-16">
        {{-- Aside (Figma: Aside / Background+Shadow) --}}
        <aside class="flex w-full flex-col gap-8 rounded-[40px] bg-sunken p-8 drop-shadow-[0_1px_1px_rgba(0,0,0,0.05)] sm:p-10 lg:sticky lg:top-24 lg:w-[372px] lg:shrink-0">
            <div class="flex flex-col gap-8">
                <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/60">Your reservation</p>
                <h2 class="font-serif text-[48px] leading-[1.15] text-roast lg:text-[64px] lg:leading-[74px]">Daily café</h2>
            </div>

            @include('site.reservations._cup')

            <dl class="flex flex-col gap-6">
                <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                    <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Date</dt>
                    <dd class="text-base font-medium text-roast" x-text="date ? labels[date] : '—'">{{ $cafe['dateLabels'][$selectedDate] ?? '—' }}</dd>
                </div>
                <div class="flex items-end justify-between border-b border-ink/10 pb-4">
                    <dt class="text-[12px] font-bold uppercase leading-4 tracking-[0.6px] text-ink/40">Time</dt>
                    <dd class="text-base font-medium text-roast" x-text="start ? start + ' – ' + end : '—'">{{ $initialStart ? $initialStart['time'].' – '.$initialEnd : '—' }}</dd>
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
                <p class="font-serif text-[30px] leading-9 text-roast">Bayar di tempat</p>
                <p class="text-caption text-ink/60">Tanpa DP. Pesan menu dan bayar di tempat.</p>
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
                    <a href="{{ route('site.reservations.create') }}" @click.prevent="switchTo('omakase')" class="flex min-h-[300px] flex-col gap-4 rounded-[32px] bg-sunken p-8 shadow-[0_10px_15px_-3px_rgba(0,0,0,0.1)] transition hover:opacity-90">
                        <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/60">Session</p>
                        <img src="{{ asset('images/reservations/icon-omakase.svg') }}" alt="" width="81" height="76" class="h-[76px] w-[81px] brightness-0">
                        <p class="font-serif text-[30px] leading-9 text-roast">Omakase session</p>
                        <p class="max-w-[300px] text-sm font-light leading-[22.75px] text-roast opacity-80">Three courses and a dessert, poured by the brewer for three guests.</p>
                    </a>

                    <div class="flex min-h-[300px] flex-col gap-4 rounded-[32px] bg-espresso p-8 text-ink-inverse" aria-current="true">
                        <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] opacity-60">Daily</p>
                        <img src="{{ asset('images/reservations/icon-daily-cafe.svg') }}" alt="" width="120" height="105" class="-my-3 -ml-3 h-[105px] w-[120px] invert">
                        <p class="font-serif text-[30px] leading-9">Daily café</p>
                        <p class="max-w-[300px] text-sm font-light leading-[22.75px] opacity-80">Duduk di meja bersama: ngobrol, bekerja, atau belajar.</p>
                    </div>
                </div>
            </section>

            {{-- Section 02: Pick a day --}}
            <section class="flex flex-col gap-6">
                <div>
                    <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/40">Section 02</p>
                    <h2 class="mt-2 font-serif text-[36px] leading-10 text-ink">Pick a day</h2>
                </div>

                @include('site.reservations._calendar', [
                    'month' => $cafe['month'],
                    'route' => 'site.reservations.cafe',
                    'dates' => $cafe['openDates'],
                    'selectedDate' => $selectedDate,
                    'caption' => $cafe['hoursCaption'],
                ])

                @if ($cafe['openDates']->isEmpty())
                    <p class="text-sm text-ink-secondary">Tidak ada jam buka café yang tersisa di bulan ini. Coba bulan berikutnya.</p>
                @endif
            </section>

            {{-- Section 03: Pick a batch / duration --}}
            @if ($selectedDate)
                <form method="GET" action="{{ route('site.reservations.cafe.seats') }}" class="flex flex-col gap-6">
                    <input type="hidden" name="date" :value="date" value="{{ $selectedDate }}">
                    <input type="hidden" name="start" :value="start" value="{{ $initialStart['time'] ?? '' }}">
                    <input type="hidden" name="hours" :value="hours" value="{{ $initialHours }}">

                    <div>
                        <p class="text-[12px] font-bold uppercase leading-4 tracking-[2px] text-ink/40">Section 03</p>
                        <h2 class="mt-2 font-serif text-[36px] leading-10 text-ink">Pick a batch / duration</h2>
                    </div>

                    @if ($errors->any())
                        <div class="rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-ink" role="alert">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-col gap-3">
                        <p class="text-[10px] font-bold uppercase tracking-[2px] text-ink">Jam mulai</p>
                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Jam mulai">
                            <template x-for="slot in starts" :key="date + slot.time">
                                <button
                                    type="button"
                                    role="radio"
                                    @click="pickStart(slot.time)"
                                    :aria-checked="(start === slot.time).toString()"
                                    :class="start === slot.time ? 'border-espresso bg-espresso text-ink-inverse' : 'border-espresso text-ink hover:bg-sunken'"
                                    class="{{ $pill }}"
                                    x-text="slot.time"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <p class="text-[10px] font-bold uppercase tracking-[2px] text-ink">Duration</p>
                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Durasi">
                            @foreach (range(1, 4) as $duration)
                                <button
                                    type="button"
                                    role="radio"
                                    @click="hours = {{ $duration }}"
                                    :disabled="{{ $duration }} > maxHours"
                                    :aria-checked="(hours === {{ $duration }}).toString()"
                                    :class="hours === {{ $duration }} ? 'border-espresso bg-espresso text-ink-inverse' : 'border-espresso text-ink hover:bg-sunken'"
                                    class="{{ $pill }} min-w-[88px]"
                                >{{ $duration }}h</button>
                            @endforeach
                        </div>
                        <p class="text-caption text-ink-secondary" x-show="maxHours < 4" x-cloak>Durasi dibatasi jam tutup café hari itu.</p>
                    </div>

                    <div class="flex justify-end pt-12">
                        <button
                            type="submit"
                            :disabled="! start"
                            class="flex items-center gap-3 rounded-2xl bg-ink px-10 py-5 text-[12px] font-bold uppercase tracking-[2px] text-ink-inverse transition hover:opacity-90 disabled:pointer-events-none disabled:opacity-40"
                        >
                            Continue to take a seat
                            <img src="{{ asset('images/reservations/icon-arrow.svg') }}" alt="" width="10" height="10" class="size-2.5">
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
