{{--
    Hasil Cek Reservasi (Figma: "Cek Reservasi / 02 Hasil" 229:1949, "03 Konfirmasi batal" 229:1994, "04 Dibatalkan" 229:2048).
    Variabel: $reservation (confirmed atau cancelled, dengan guest dan seats).
    Info batas batal dan refund manual di bawah rincian adalah tambahan dari PRD (tidak ada di Figma).
--}}
@use('App\Models\Reservation')
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $isOmakase = $reservation->service_type === Reservation::SERVICE_OMAKASE;
    $isCancelled = $reservation->status === Reservation::STATUS_CANCELLED;
    $isPaid = $reservation->payment_status === 'paid';
    $received = $reservation->receivedAmount();
    $refundLabel = $isPaid ? 'pembayaran' : 'DP';
    $seatPlace = ($isOmakase ? 'Brewer Bar ' : 'Meja bersama ').$reservation->seatCodes();
    $deadline = $reservation->guestCancelDeadline();

    $rows = [
        'Kode' => '#'.$reservation->code,
        'Layanan' => Reservation::SERVICE_LABELS[$reservation->service_type],
        'Tanggal' => $reservation->date->locale('id')->translatedFormat('D, j M Y').' · '.substr($reservation->start_time, 0, 5)
            .($isOmakase ? '' : ' – '.substr($reservation->end_time, 0, 5)).' WIB',
        'Kursi' => $seatPlace,
    ];

    if ($isOmakase && $isPaid) {
        $rows['Total terbayar'] = $rupiah($reservation->total_amount);
    } elseif ($isOmakase) {
        $rows['DP dibayar'] = $rupiah($reservation->dp_amount);
        $rows['Sisa di tempat'] = $rupiah($reservation->remainingAmount());
    } else {
        $rows['Pembayaran'] = $isPaid ? 'Lunas' : 'Bayar di tempat';
    }

    $button = 'rounded-full px-6 py-3 text-sm transition';
@endphp

<x-site-layout :title="$isCancelled ? 'Reservasi dibatalkan' : 'Reservasi kamu'" :wizard="true">
    <div class="flex min-h-[calc(100vh-72px)] items-center justify-center px-4 py-12">
        @if ($isCancelled)
            {{-- 04 Dibatalkan --}}
            <div class="flex w-full max-w-[600px] flex-col gap-6 rounded-[40px] border border-line bg-sunken p-6 sm:p-12">
                <p class="flex w-fit items-center gap-2 rounded-full border border-line px-3 py-1 text-label font-medium text-ink">
                    <span class="size-2 rounded-full bg-danger"></span>
                    Dibatalkan
                </p>
                <div class="flex flex-col gap-2">
                    <p class="text-overline font-bold uppercase text-ink-secondary">Reservasi dibatalkan</p>
                    <h1 class="font-serif text-[44px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Kursimu sudah dilepas.</h1>
                    <p class="text-base text-ink-secondary">
                        Reservasi #{{ $reservation->code }} dibatalkan.
                        @if ($received > 0)
                            Tim kami akan menghubungimu lewat WhatsApp untuk pengembalian {{ $refundLabel }} {{ $rupiah($received) }}.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('site.reservations.create') }}" class="{{ $button }} bg-espresso text-ink-inverse hover:opacity-90">Pesan jadwal baru</a>
                    <a href="{{ route('site.home') }}" class="{{ $button }} text-ink hover:bg-surface">Kembali ke beranda</a>
                </div>
            </div>
        @else
            {{-- 02 Hasil + 03 Konfirmasi batal --}}
            <div x-data="{ confirming: false }" class="flex w-full max-w-[640px] flex-col gap-6 rounded-[40px] border border-line bg-sunken p-6 sm:p-12">
                <p class="flex w-fit items-center gap-2 rounded-full border border-line px-3 py-1 text-label font-medium text-ink">
                    <span class="size-2 rounded-full bg-success"></span>
                    {{ Reservation::STATUS_LABELS[$reservation->status] }}
                </p>

                <div class="flex flex-col gap-2">
                    <p class="text-overline font-bold uppercase text-ink-secondary">Reservasi kamu</p>
                    <h1 class="font-serif text-[44px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">{{ $reservation->guest?->name }}</h1>
                </div>

                <dl class="flex flex-col gap-3">
                    @foreach ($rows as $label => $value)
                        <div class="flex items-center justify-between gap-4 border-b border-line pb-3">
                            <dt class="text-label font-medium uppercase text-ink-secondary">{{ $label }}</dt>
                            <dd class="text-right text-base text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($errors->hasAny(['cancel', 'confirm']))
                    <p class="rounded-[32px] border border-danger px-4 py-3 text-sm text-danger" role="alert">{{ $errors->first('cancel') ?: $errors->first('confirm') }}</p>
                @endif

                <p class="text-caption text-ink-secondary">
                    @if ($reservation->canBeCancelledByGuest())
                        Bisa dibatalkan sampai {{ $deadline->locale('id')->translatedFormat('D, j M') }} pukul {{ $deadline->format('H:i') }} WIB (1 jam sebelum sesi).
                        @if ($received > 0)
                            {{ ucfirst($refundLabel) }} dikembalikan manual oleh owner lewat WhatsApp.
                        @endif
                    @else
                        Pembatalan ditutup 1 jam sebelum sesi. Ada kendala? Hubungi kami lewat WhatsApp.
                    @endif
                </p>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('site.reservations.show', $reservation) }}" class="{{ $button }} bg-espresso text-ink-inverse hover:opacity-90">Lihat Session Pass</a>
                    @if ($reservation->canBeCancelledByGuest())
                        <button type="button" @click="confirming = true" class="{{ $button }} text-ink hover:bg-surface">Batalkan reservasi</button>
                    @endif
                </div>

                @if ($reservation->canBeCancelledByGuest())
                    {{-- 03 Konfirmasi batal --}}
                    <div x-show="confirming" x-cloak x-on:keydown.escape.window="confirming = false"
                        class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-title">
                        <div class="fixed inset-0 bg-black/50" x-show="confirming" x-transition.opacity @click="confirming = false" aria-hidden="true"></div>

                        <div x-show="confirming" x-transition x-effect="confirming && $nextTick(() => $refs.keep.focus())"
                            class="relative flex w-full max-w-[480px] flex-col gap-4 rounded-[40px] border border-line bg-page p-6 sm:p-8">
                            <h2 id="cancel-title" class="font-serif text-[40px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Batalkan reservasi ini?</h2>
                            <p class="text-base text-ink-secondary">
                                {{ $isOmakase ? 'Kursi' : 'Meja' }} {{ str_replace(', ', ' dan ', $reservation->seatCodes()) }}
                                pada {{ $reservation->date->locale('id')->translatedFormat('D, j M') }} pukul {{ substr($reservation->start_time, 0, 5) }}
                                akan dibuka kembali untuk tamu lain.
                                @if ($received > 0)
                                    Soal {{ $refundLabel }}, tim kami menghubungimu lewat WhatsApp.
                                @endif
                            </p>
                            <form method="POST" action="{{ route('site.reservations.cancel', $reservation) }}" class="flex flex-wrap gap-3">
                                @csrf
                                <input type="hidden" name="confirm" value="1">
                                <button type="button" x-ref="keep" @click="confirming = false" class="{{ $button }} bg-espresso text-ink-inverse hover:opacity-90">Tetap simpan</button>
                                <button type="submit" class="{{ $button }} text-ink hover:bg-sunken">Ya, batalkan</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-site-layout>
