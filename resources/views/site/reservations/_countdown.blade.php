{{--
    Banner tahan kursi (Figma: "Hold banner" di 03 Guest Form dan 04 Payment). Sisa detik dihitung server
    (hold_expires_at - sekarang), jadi tidak bergantung pada jam laptop tamu.
    Variabel: $reservation, $message, $dot (opsional, titik hijau di depan pesan).
--}}
@php
    $secondsLeft = max(0, (int) now()->diffInSeconds($reservation->hold_expires_at, false));
    $dot = $dot ?? false;
@endphp
<div
    x-data="{ left: {{ $secondsLeft }}, get label() { const m = Math.floor(this.left / 60), s = this.left % 60; return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0'); } }"
    x-init="const timer = setInterval(() => { if (left > 0) { left-- } else { clearInterval(timer) } }, 1000)"
    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-[28px] border border-line bg-sunken px-6 py-3 sm:rounded-full"
    role="timer"
>
    <p class="flex items-center gap-2 text-sm text-ink">
        @if ($dot)
            <span class="size-2 shrink-0 rounded-full bg-success" x-show="left > 0"></span>
        @endif
        <span x-show="left > 0">{{ $message }}</span>
        <span x-show="left === 0" x-cloak class="text-danger">Waktu tahan kursi habis. Kursi dilepas kembali, silakan pilih ulang.</span>
    </p>
    <p class="flex items-center gap-2">
        <span class="text-overline font-bold uppercase text-ink-secondary">Sisa waktu</span>
        <span class="font-serif text-[32px] leading-[1.15] text-ink" x-text="label">{{ sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</span>
    </p>
</div>
