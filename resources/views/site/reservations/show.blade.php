{{--
    Session Pass (Figma: "Shared / 05 Session Pass", node 51:893; Daily café: "Shared / 05 Session Pass (Daily café)", node 205:1503).
    Baris "Preference" diganti jenis sesi (PRD bagian 5); Daily café memakai baris Durasi dan jam mulai–selesai.
    Barcode hanya tampilan untuk pengembangan nanti; check-in sekarang lewat klik admin.
--}}
@use('App\Models\Reservation')
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $isOmakase = $reservation->service_type === Reservation::SERVICE_OMAKASE;
    $isActive = $reservation->status === Reservation::STATUS_CONFIRMED;
    $isPaid = $reservation->payment_status === 'paid';
    $headline = match ($reservation->status) {
        Reservation::STATUS_CONFIRMED => 'Your seat is confirmed.',
        Reservation::STATUS_CANCELLED => 'Reservasi ini dibatalkan.',
        default => 'Reservasi ini sudah kedaluwarsa.',
    };

    // Barcode hiasan dari kode reservasi: batang 1–5 px, jarak 2 px, lebar total maksimal 216 px.
    $bars = [];
    $width = 0;
    foreach (str_split(md5($reservation->code).md5(strrev($reservation->code))) as $char) {
        $bar = 1 + hexdec($char) % 5;
        if ($width + $bar > 216) {
            break;
        }
        $bars[] = $bar;
        $width += $bar + 2;
    }

    $rows = $isOmakase ? [
        'Date' => $reservation->date->locale('id')->translatedFormat('D, j M Y'),
        'Time' => substr($reservation->start_time, 0, 5).' WIB',
        'Seat' => 'Brewer Bar '.$reservation->seatCodes(),
        'Session' => Reservation::SERVICE_LABELS[$reservation->service_type],
    ] : [
        'Date' => $reservation->date->locale('id')->translatedFormat('D, j M Y'),
        'Time' => substr($reservation->start_time, 0, 5).' – '.substr($reservation->end_time, 0, 5).' WIB',
        'Seat' => 'Sharing table '.$reservation->seatCodes(),
        'Durasi' => $reservation->duration_hours.' jam',
    ];
@endphp

<x-site-layout title="Session Pass" :wizard="true">
    <div class="flex flex-col items-center gap-8 px-4 pb-16 pt-12 lg:px-12">
        <div class="flex flex-col items-center gap-2 text-center">
            <p class="flex items-center gap-2 text-overline font-bold uppercase text-ink-secondary">
                <span @class(['size-2 rounded-full', 'bg-success' => $isActive, 'bg-danger' => ! $isActive])></span>
                Your session pass · {{ $isOmakase ? ($isPaid ? 'Lunas' : 'DP dibayar via QRIS') : 'Bayar di tempat' }}
            </p>
            <h1 class="font-display text-[36px] font-light leading-[1.1] tracking-[-0.48px] text-ink sm:text-[48px]">{{ $headline }}</h1>
        </div>

        @if (session('success'))
            <p class="rounded-2xl border border-success/40 bg-success/10 px-4 py-2 text-sm text-ink" role="status">{{ session('success') }}</p>
        @endif

        <article @class([
            'relative flex w-full max-w-[880px] flex-col overflow-hidden rounded-[32px] border border-line bg-surface shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)] md:flex-row',
            'opacity-60' => ! $isActive,
        ])>
            <div class="flex min-w-0 flex-1 flex-col gap-7 p-6 sm:p-10">
                <p class="text-overline font-bold uppercase text-ink-secondary">{{ Reservation::SERVICE_LABELS[$reservation->service_type] }}</p>
                <p class="font-serif text-[44px] italic leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">{{ $reservation->guest?->name }}</p>

                <dl class="flex flex-col">
                    @foreach ($rows as $label => $value)
                        <div class="flex items-center justify-between gap-4 border-b border-line py-4">
                            <dt class="text-overline font-bold uppercase text-ink-secondary">{{ $label }}</dt>
                            <dd class="text-right text-base text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @unless ($isOmakase)
                    <div class="flex flex-col gap-1 rounded-2xl bg-sunken p-4">
                        <p class="text-overline font-bold uppercase text-ink-secondary">Catatan</p>
                        <p class="font-serif text-[24px] italic leading-[1.3] text-ink">Tanpa DP. Menu dibayar di tempat.</p>
                    </div>
                @endunless

                @if ($isOmakase && $reservation->omakaseSession?->shared_topic)
                    <div class="flex flex-col gap-1 rounded-2xl bg-sunken p-4">
                        <p class="text-overline font-bold uppercase text-ink-secondary">Sitting topic</p>
                        <p class="font-serif text-[24px] italic leading-[1.3] text-ink">“{{ $reservation->omakaseSession->shared_topic }}”</p>
                    </div>
                @endif
            </div>

            {{-- Perforation + notches --}}
            <div class="relative border-t border-dashed border-line md:border-l md:border-t-0" aria-hidden="true">
                <span class="absolute -left-[14px] -top-[14px] hidden size-7 rounded-full border border-line bg-page md:block"></span>
                <span class="absolute -bottom-[14px] -left-[14px] hidden size-7 rounded-full border border-line bg-page md:block"></span>
            </div>

            <div class="flex flex-col items-center justify-center gap-5 p-8 text-center md:w-[280px] md:shrink-0">
                <p class="text-overline font-bold uppercase text-ink-secondary">{{ $isOmakase ? 'Scan at the bar' : 'Scan at the entrance' }}</p>
                <div class="flex h-24 w-[216px] items-stretch gap-[2px] overflow-hidden" aria-hidden="true">
                    @foreach ($bars as $bar)
                        <span class="shrink-0 bg-ink" style="width: {{ $bar }}px"></span>
                    @endforeach
                </div>
                <p class="text-label font-medium text-ink">#{{ $reservation->code }}</p>

                <div class="flex flex-col items-center gap-1">
                    @if ($isOmakase)
                        <p class="text-overline font-bold uppercase text-ink-secondary">{{ $isPaid ? 'Total terbayar' : 'DP terbayar' }}</p>
                        <p class="font-serif text-[32px] leading-[1.15] text-ink">{{ $rupiah($isPaid ? $reservation->total_amount : $reservation->dp_amount) }}</p>
                        @unless ($isPaid)
                            <p class="text-caption text-ink-secondary">Sisa {{ $rupiah($reservation->remainingAmount()) }} dibayar di tempat</p>
                        @endunless
                    @elseif ($isPaid)
                        <p class="text-overline font-bold uppercase text-ink-secondary">Pembayaran</p>
                        <p class="font-serif text-[32px] leading-[1.15] text-ink">Lunas</p>
                    @else
                        <p class="text-overline font-bold uppercase text-ink-secondary">Pembayaran</p>
                        <p class="font-serif text-[32px] leading-[1.15] text-ink">Di tempat</p>
                        <p class="text-caption text-ink-secondary">Tanpa DP, tidak ada biaya di muka</p>
                    @endif
                </div>
            </div>
        </article>

        <div class="flex max-w-[880px] flex-col gap-1 text-center">
            <p class="text-sm text-ink-secondary">Arrive on time. We wait up to 10 minutes after the start. Phones face down, the bar is for the people at it.</p>
            <p class="text-caption text-ink-secondary">Simpan kode <strong class="font-medium text-ink">{{ $reservation->code }}</strong> dan nomor WhatsApp-mu untuk <a href="{{ route('site.reservations.check') }}" class="underline">Cek Reservasi</a> atau <a href="{{ route('site.reservations.manage', $reservation) }}" class="underline">pembatalan</a> (paling lambat 1 jam sebelum sesi).</p>
        </div>

        <div class="flex flex-wrap justify-center gap-3 print:hidden">
            <button type="button" onclick="window.print()" class="rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken">Download Session Pass</button>
            <a href="{{ route('site.home') }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Back to home</a>
        </div>
    </div>
</x-site-layout>
