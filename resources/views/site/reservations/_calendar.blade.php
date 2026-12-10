{{--
    Kalender "Pick a day" langkah 01 (Figma: Calendar, klik hari = CHANGE_TO di tempat). Hari yang bisa dipilih
    diganti tanpa memuat halaman lewat pickDate() milik panel (Alpine); href tetap ada sebagai cadangan tanpa JS.
    Ganti bulan tetap memuat ulang (data bulan lain belum ada di halaman).
    Variabel: $month, $route (route langkah 01 panel ini), $dates (tanggal yang bisa dipilih), $selectedDate, $caption.
--}}
@use('Illuminate\Support\Carbon')
@php
    $weeks = collect(Carbon::parse($month)->startOfWeek(Carbon::SUNDAY)->daysUntil($month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY)))->chunk(7);
    $circle = 'flex size-10 items-center justify-center rounded-full text-sm sm:size-12 sm:text-base';
    $arrow = 'flex size-8 items-center justify-center rounded-full border border-line text-ink transition';
    $selectedClass = 'bg-inverse text-ink-inverse';
    $openClass = 'border border-line-strong text-ink hover:bg-surface';
@endphp
<div class="flex flex-col gap-4 rounded-[40px] border border-line bg-sunken p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 px-2">
        <div class="flex items-center gap-3">
            <p class="font-serif text-[32px] leading-[1.15] text-ink">{{ $month->locale('en')->translatedFormat('F Y') }}</p>
            @if ($month->isSameMonth(today()))
                <span class="{{ $arrow }} opacity-30" aria-hidden="true">‹</span>
            @else
                <a href="{{ route($route, ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="{{ $arrow }} hover:border-line-strong" aria-label="Bulan sebelumnya">‹</a>
            @endif
            <a href="{{ route($route, ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="{{ $arrow }} hover:border-line-strong" aria-label="Bulan berikutnya">›</a>
        </div>
        <p class="text-caption text-ink-secondary">{{ $caption }}</p>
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
                    @php $key = $day->toDateString(); @endphp
                    <div class="flex h-10 flex-1 items-center justify-center sm:h-12">
                        @if (! $day->isSameMonth($month))
                            {{-- hari di luar bulan ini dikosongkan --}}
                        @elseif ($dates->contains($key))
                            <a
                                href="{{ route($route, ['date' => $key]) }}"
                                @click.prevent="pickDate('{{ $key }}')"
                                @class([$circle, 'transition', $selectedClass => $key === $selectedDate, $openClass => $key !== $selectedDate])
                                :class="{ '{{ $selectedClass }}': date === '{{ $key }}', '{{ $openClass }}': date !== '{{ $key }}' }"
                                @if ($key === $selectedDate) aria-current="date" @endif
                                :aria-current="date === '{{ $key }}' ? 'date' : null"
                            >{{ $day->day }}</a>
                        @else
                            <span class="{{ $circle }} border border-line text-ink-secondary opacity-45">{{ $day->day }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
