{{--
    Room Map 3D (Figma: komponen "Room Map 3D", dipakai di Take a Seat dan "Admin / 01b Dashboard (Room Map)").
    Milik Arya. Gambar 3D dibuat resources/js/room-map (three.js), dimuat otomatis oleh app.js bila komponen ini ada.

    Wizard (mode select), di dalam x-data yang punya array `selected` dan fungsi `toggle(code)`:
        <x-room-map
            mode="select"
            :url="route('api.seats.omakase', $session)"
            :seats="$seats"
            :max="$max"
            x-bind:data-selected="selected.join(',')"
            x-on:room-map-toggle="toggle($event.detail.code)"
            x-on:room-map-lost="$event.detail.codes.forEach(code => selected.includes(code) && toggle(code))"
        />
    Peta tidak menyimpan pilihan sendiri: klik kursi → event room-map-toggle, kursi pilihan yang diambil tamu lain →
    event room-map-lost. Tombol kursi cadangan (B1–T5) ada di bawah peta: terlihat di layar kecil (Figma mobile),
    tersembunyi tapi tetap bisa difokus keyboard di layar lebar, dan selalu terlihat bila WebGL tidak tersedia.

    Dashboard admin (mode readonly): <x-room-map :url="..." :seats="..." />

    API yang dibaca (GET, polling tiap $interval ms): {"data": [{"code": "B1", "status": "available|held|booked|blocked",
    "label": "Nadia · Lunas" (opsional, admin), "tone": "success|danger|dark" (opsional)}]}.
    Kursi yang tidak ada di respons tampil pudar (zona lain, mis. T1–T5 saat sesi Omakase).
--}}
@props([
    'url' => null,
    'mode' => 'readonly',
    'seats' => [],
    'max' => 3,
    'interval' => 5000,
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

    <div class="flex flex-wrap items-center justify-center gap-6">
        <span class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary"><span class="size-[14px] rounded-full border-[1.5px] border-espresso bg-page"></span>Tersedia</span>
        @if ($isSelect)
            <span class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary"><span class="size-[14px] rounded-full bg-seat-selected"></span>Dipilih</span>
        @endif
        <span class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary"><span class="size-[14px] rounded-full bg-seat-occupied"></span>Terisi</span>
    </div>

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
