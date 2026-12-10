{{-- Langkah wizard (Figma: Stepper, Flow=Omakase/Daily café, Device=Desktop/Mobile). Variabel: $current, $flow ('omakase' default, 'cafe' = 3 langkah tanpa Payment). --}}
@php
    $steps = ($flow ?? 'omakase') === 'cafe'
        ? [1 => 'Visit & schedule', 2 => 'Take a seat', 3 => 'Your details']
        : [1 => 'Visit & schedule', 2 => 'Take a seat', 3 => 'Guest form', 4 => 'Payment'];
@endphp
<div class="flex justify-center">
    {{-- Desktop --}}
    <ol class="hidden items-center gap-6 rounded-full border border-line bg-sunken px-6 py-3 md:flex" aria-label="Langkah reservasi">
        @foreach ($steps as $number => $label)
            <li class="flex items-center gap-6">
                <span class="flex items-center gap-2" @if ($number === $current) aria-current="step" @endif>
                    <span @class([
                        'flex size-6 items-center justify-center rounded-full text-[10px] font-bold leading-[1.4] tracking-[1.2px]',
                        'bg-inverse text-ink-inverse' => $number === $current,
                        'border border-line-strong text-ink' => $number < $current,
                        'border border-line text-ink-secondary' => $number > $current,
                    ])>{{ sprintf('%02d', $number) }}</span>
                    <span @class(['whitespace-nowrap text-label font-medium uppercase', 'text-ink' => $number <= $current, 'text-ink-secondary' => $number > $current])>{{ $label }}</span>
                </span>
                @unless ($loop->last)
                    <span class="h-px w-12 bg-line" aria-hidden="true"></span>
                @endunless
            </li>
        @endforeach
    </ol>

    {{-- Mobile: progress ringkas --}}
    <div class="w-full md:hidden">
        <div class="flex items-center justify-between text-label font-medium uppercase">
            <span class="text-ink">{{ sprintf('%02d', $current) }} · {{ $steps[$current] }}</span>
            <span class="text-ink-secondary">{{ $current }} dari {{ count($steps) }}</span>
        </div>
        <div class="mt-2 h-1 w-full rounded-full bg-line" aria-hidden="true">
            <div class="h-1 rounded-full bg-inverse" style="width: {{ $current / count($steps) * 100 }}%"></div>
        </div>
    </div>
</div>
