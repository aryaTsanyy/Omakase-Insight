@props([
    'url' => null,
    'mode' => 'readonly',
    'seats' => [],
    'max' => 3,
    'interval' => 5000,
    'legend' => true,
])

@php
    // Status awal tanpa data reservasi/tamu, agar peta langsung berwarna sebelum polling pertama selesai.
    $initial = collect($seats)
        ->map(fn ($seat) => [
            'code' => $seat['code'],
            'status' => $seat['status'],
            'label' => $seat['label'] ?? null,
            'tone' => $seat['tone'] ?? null,
        ])
        ->values();
    $isSelect = $mode === 'select';
    $seatRows = ['Brewer Bar' => ['B1', 'B2', 'B3'], 'Meja bersama' => ['T1', 'T2', 'T3', 'T4', 'T5']];
@endphp

<div {{ $attributes->class(['flex flex-col gap-4 rounded-[40px] bg-sunken p-4 sm:p-6'])->merge(['data-room-map-card' => true]) }}>
    <div
        class="aspect-[2/1] w-full sm:aspect-[940/430]"
        data-room-map
        data-mode="{{ $isSelect ? 'select' : 'readonly' }}"
        data-url="{{ $url }}"
        data-max="{{ $max }}"
        data-interval="{{ $interval }}"
        data-initial="{{ $initial->toJson() }}"
    >
        <div class="flex h-full items-center justify-center text-caption text-ink-secondary">Memuat peta ruangan…</div>
    </div>

    <p class="sr-only" aria-live="polite" data-room-map-announcer></p>

    @if ($legend)
        <div class="flex flex-wrap items-center justify-center gap-6">
            <span class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary"><span class="size-[14px] rounded-full border-[1.5px] border-espresso bg-page"></span>Tersedia</span>
            @if ($isSelect)
                <span class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary"><span class="size-[14px] rounded-full bg-seat-selected"></span>Dipilih</span>
            @endif
            <span class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary"><span class="size-[14px] rounded-full bg-seat-occupied"></span>Terisi</span>
        </div>
    @endif

    @if ($isSelect)
        <div class="flex flex-col gap-4 sm:sr-only sm:focus-within:not-sr-only" data-room-map-buttons>
            @foreach ($seatRows as $rowLabel => $codes)
                <div class="flex flex-col gap-2">
                    <p class="text-overline font-bold uppercase text-ink-secondary">{{ $rowLabel }}</p>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($codes as $code)
                            <button type="button" class="rm-seat-btn" data-room-map-seat="{{ $code }}" data-status="inactive" aria-pressed="false" disabled>{{ $code }}</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
