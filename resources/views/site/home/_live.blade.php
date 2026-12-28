{{-- Isi kartu "Live from the room" ($live dari App\Services\LiveRoom). Dipakai homepage dan route site.live. --}}
@php
    $seat = fn (string $status): string => match ($status) {
        'available' => 'border-espresso',
        'blocked' => 'border-ink-disabled/60',
        default => 'border-espresso bg-espresso',
    };
    $legend = ['Free' => 'available', 'Taken' => 'booked', 'Not open' => 'blocked'];
@endphp

<p class="text-overline font-bold uppercase text-ink-secondary">Live from the room · {{ $live['now']->format('H:i') }}</p>
<p class="mt-4 flex flex-wrap items-end gap-x-4">
    <span class="font-serif text-[72px] leading-none text-ink sm:text-[88px]">{{ $live['bar_free'] }} / {{ $live['bar']->count() }}</span>
    <span class="pb-2 text-base text-ink-secondary">omakase seats free</span>
</p>
<p class="mt-5 text-sm text-ink-secondary">{{ $live['bar_text'] }} {{ $live['table_text'] }}</p>

<div class="mt-6 grid gap-8 rounded-2xl border border-dashed border-line bg-white/40 p-6 text-center sm:grid-cols-2">
    @foreach ([['Bar counter', $live['bar'], 'h-[70px] w-[150px]', $live['bar_free']], ['Sharing table', $live['table'], 'h-11 w-[190px]', $live['table_free']]] as [$name, $seats, $size, $free])
        <div class="flex flex-col items-center justify-end">
            <span class="{{ $size }} max-w-full border border-ink-secondary/60" aria-hidden="true"></span>
            <span class="mt-3 flex gap-3">
                @foreach ($seats as $item)
                    <span class="size-5 rounded-full border-[1.5px] {{ $seat($item['status']) }}" title="{{ $item['code'] }} · {{ \App\Services\SeatStatus::LABELS[$item['status']] }}"></span>
                @endforeach
            </span>
            <span class="mt-3 text-overline font-bold uppercase text-ink">{{ $name }} · {{ $free }} of {{ $seats->count() }} free</span>
        </div>
    @endforeach
</div>

<ul class="mt-6 flex flex-wrap gap-6 text-label text-ink-secondary">
    @foreach ($legend as $label => $status)
        <li class="flex items-center gap-2"><span class="size-3 rounded-full border-[1.5px] {{ $seat($status) }}" aria-hidden="true"></span>{{ $label }}</li>
    @endforeach
</ul>
<p class="mt-5 text-label text-ink-secondary">Updated {{ $live['now']->format('H:i') }} WIB · refreshes automatically</p>
