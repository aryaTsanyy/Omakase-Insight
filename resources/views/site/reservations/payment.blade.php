{{--
    Wizard 04 · Payment (Figma: "Shared / 04 Payment & Confirmation (v2)", node 200:1009). QRIS disimulasikan
    (PRD bagian 5): "Saya sudah membayar" = bayar berhasil, "Simulasikan gagal" = bayar gagal.
    Integrasi gateway asli menyusul setelah semua fitur selesai.
--}}
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');

    // QR hiasan 21 × 21 modul (8 px) dari kode reservasi, dengan tiga penanda sudut seperti QR asli.
    $hash = '';
    for ($i = 0; strlen($hash) < 441; $i++) {
        $hash .= md5($reservation->code.$i);
    }
    $finder = function (int $row, int $col): ?bool {
        foreach ([[0, 0], [0, 14], [14, 0]] as [$r, $c]) {
            if ($row >= $r && $row < $r + 7 && $col >= $c && $col < $c + 7) {
                $dr = $row - $r;
                $dc = $col - $c;

                return $dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4);
            }
            if ($row >= $r - 1 && $row <= $r + 7 && $col >= $c - 1 && $col <= $c + 7) {
                return false;
            }
        }

        return null;
    };
@endphp

<x-site-layout title="Pembayaran" :wizard="true">
    <div class="mx-auto flex max-w-[1440px] flex-col gap-8 px-4 pb-12 pt-8 lg:px-8">
        @include('site.reservations._steps', ['current' => 4])

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            @include('site.reservations._summary', ['reservation' => $reservation])

            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <div class="flex flex-col gap-2 font-serif text-[40px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">
                    <h1>Finalize</h1>
                    <p class="italic">your experience</p>
                </div>

                @include('site.reservations._countdown', ['message' => 'Selesaikan pembayaran sebelum waktu habis, atau kursi dilepas kembali.'])

                @error('result')
                    <p class="rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-ink" role="alert">{{ $message }}</p>
                @enderror

                <div class="flex flex-col gap-6 md:flex-row md:items-start">
                    {{-- QRIS card --}}
                    <div class="flex w-full flex-col items-center gap-4 rounded-[40px] bg-inverse p-8 md:w-[340px] md:shrink-0">
                        <p class="text-overline font-bold uppercase text-ink-inverse">QRIS</p>
                        <div class="relative size-[220px] overflow-hidden rounded-2xl bg-page" aria-hidden="true">
                            @for ($row = 0; $row < 21; $row++)
                                @for ($col = 0; $col < 21; $col++)
                                    @php $on = $finder($row, $col) ?? (hexdec($hash[$row * 21 + $col]) % 2 === 0); @endphp
                                    @if ($on)
                                        <span class="absolute size-2 bg-ink" style="left: {{ 26 + $col * 8 }}px; top: {{ 26 + $row * 8 }}px"></span>
                                    @endif
                                @endfor
                            @endfor
                        </div>
                        <p class="text-overline font-bold uppercase text-ink-inverse">DP 50% · {{ $reservation->guest_count }} kursi</p>
                        <p class="font-display text-[36px] font-light leading-[1.15] tracking-[-0.36px] text-ink-inverse">{{ $rupiah($reservation->dp_amount) }}</p>
                        <p class="flex items-center gap-2 text-sm text-ink-inverse"><span class="size-2 rounded-full bg-surface"></span>Menunggu pembayaran</p>
                    </div>

                    {{-- How to pay --}}
                    <div class="flex min-w-0 flex-1 flex-col gap-6">
                        <p class="text-overline font-bold uppercase text-ink-secondary">Cara membayar</p>
                        @foreach ([
                            'Buka aplikasi bank atau e-wallet yang mendukung QRIS.',
                            'Pindai kode QR di samping dan periksa nominal DP '.$rupiah($reservation->dp_amount).'.',
                            'Konfirmasi pembayaran. Halaman ini otomatis berpindah ke Session Pass.',
                        ] as $step)
                            <div class="flex items-start gap-4">
                                <p class="font-serif text-[32px] leading-[1.15] text-ink-secondary">{{ sprintf('%02d', $loop->iteration) }}</p>
                                <p class="pt-1 text-base text-ink">{{ $step }}</p>
                            </div>
                        @endforeach
                        <div class="flex flex-col gap-1 rounded-2xl bg-sunken p-4">
                            <p class="text-overline font-bold uppercase text-ink-secondary">Sisa pembayaran</p>
                            <p class="text-sm text-ink">{{ $rupiah($reservation->remainingAmount()) }} dibayar di tempat setelah sesi. Pembatalan lewat Cek Reservasi.</p>
                        </div>
                        <p class="text-caption text-ink-secondary">Mode simulasi: belum ada pembayaran sungguhan. “Saya sudah membayar” dianggap berhasil.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('site.reservations.pay', $reservation) }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
                    @csrf
                    <a href="{{ route('site.reservations.guest', $reservation) }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali</a>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" name="result" value="failed" class="rounded-full px-6 py-3 text-sm text-ink-secondary underline-offset-4 transition hover:underline">Simulasikan gagal</button>
                        <button type="submit" name="result" value="success" class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Saya sudah membayar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-site-layout>
