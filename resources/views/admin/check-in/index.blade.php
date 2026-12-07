{{--
    Check-in tamu (Figma: "Admin / Check-in" valid 121:2510, kode tidak ditemukan 121:2818, sudah dipakai 121:3113).
    Admin mengetik kode pass lalu klik; pindai barcode/QR menyusul (PRD). $state: valid, not_found, used, cancelled,
    expired, unpaid, other_day, atau null (belum ada kode).
--}}
@use('App\Models\Reservation')
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $isOmakase = $reservation?->service_type === Reservation::SERVICE_OMAKASE;
    $isPaid = $reservation?->payment_status === 'paid';
    $detailUrl = $reservation ? route('admin.reservations.show', ['reservation' => $reservation->code, 'q' => $reservation->code]) : null;
    $sessionLine = $reservation
        ? Reservation::SERVICE_LABELS[$reservation->service_type].' · '.$reservation->date->locale('id')->translatedFormat('D j M').' · '.substr($reservation->start_time, 0, 5)
        : null;
    $problem = match ($state) {
        'cancelled' => ['Reservasi dibatalkan', 'Reservasi '.$code.' sudah dibatalkan'.($reservation?->cancelled_at ? ' pada '.$reservation->cancelled_at->locale('id')->translatedFormat('j M, H:i') : '').'. Kursinya sudah dilepas.'],
        'expired' => ['Reservasi kedaluwarsa', 'DP untuk '.$code.' tidak dibayar dalam 10 menit, jadi kursinya sudah dilepas.'],
        'unpaid' => ['Menunggu pembayaran DP', 'Tamu belum menyelesaikan pembayaran DP via QRIS. Minta tamu menyelesaikan pembayaran dulu.'],
        'other_day' => ['Bukan jadwal hari ini', 'Reservasi '.$code.' untuk '.($reservation?->date->locale('id')->translatedFormat('l, j F Y')).'. Check-in hanya pada hari sesi.'],
        default => null,
    };
@endphp

<x-admin-layout group="operasional" page="Check-in">
    <div class="relative">
        {{-- Denah ruangan samar sebagai latar (hiasan, sama seperti Figma) --}}
        <img src="{{ asset('images/reservations/room-map.svg') }}" alt="" width="863" height="405" class="pointer-events-none absolute -left-4 top-6 hidden w-[620px] max-w-none opacity-30 lg:block" aria-hidden="true">

        <section class="relative mx-auto mt-12 flex w-full max-w-[560px] flex-col gap-4 rounded-[20px] border border-line bg-surface/95 p-6 shadow-glass-lg backdrop-blur-[8px]">
            <div class="flex flex-col gap-2">
                <h1 class="font-display text-title font-medium text-ink">Check-in tamu</h1>
                <p class="text-sm text-ink-secondary">Masukkan kode pass dari tiket tamu, atau pindai QR di layar HP tamu.</p>
            </div>

            <form method="GET" action="{{ route('admin.check-in.index') }}" class="flex flex-wrap gap-2">
                <label for="code" class="sr-only">Kode pass</label>
                <input
                    id="code"
                    name="code"
                    value="{{ old('code', $code) }}"
                    placeholder="OI-1204-37"
                    autocomplete="off"
                    autofocus
                    @class([
                        'h-[42px] min-w-0 flex-1 rounded-xl border bg-sunken px-3 text-label font-medium uppercase text-ink placeholder:normal-case placeholder:text-ink-disabled focus:border-espresso focus:ring-0',
                        'border-danger' => $state === 'not_found' || $errors->has('code'),
                        'border-line-strong' => $state !== 'not_found' && ! $errors->has('code'),
                    ])
                >
                <button type="submit" class="h-[42px] rounded-xl bg-espresso px-4 text-label font-medium text-ink-inverse transition hover:opacity-90">Cek kode</button>
                <button type="button" disabled title="Pindai QR menyusul, untuk sekarang ketik kode" class="h-[42px] cursor-not-allowed rounded-xl border border-line-strong px-4 text-label text-ink opacity-50">Pindai QR</button>
            </form>

            @if (session('success'))
                <p class="rounded-xl border border-success/40 bg-success/10 px-4 py-2 text-sm text-ink" role="status">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-danger/40 bg-danger/10 px-4 py-2 text-sm text-danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if ($state === 'valid')
                <div class="flex flex-col gap-3 rounded-2xl border border-line bg-sunken p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-display text-title font-medium text-ink">{{ $reservation->guest?->name }}</p>
                            <p class="text-caption text-ink-secondary">{{ $sessionLine }}</p>
                        </div>
                        <x-admin.status-badge tone="success">Kode valid</x-admin.status-badge>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm text-ink-secondary">Kursi</span>
                        <span class="text-label font-medium text-ink">{{ $reservation->seatCodes() }} · {{ $isOmakase ? 'Brewer Bar' : 'Meja bersama' }} ({{ $reservation->guest_count }} orang)</span>
                    </div>
                    @if ($isOmakase)
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm text-ink-secondary">{{ $isPaid ? 'Total dibayar' : 'DP dibayar' }}</span>
                            <span class="text-label font-medium text-ink">{{ $rupiah($reservation->paidAmount()) }}</span>
                        </div>
                    @endif
                    @unless ($isPaid)
                        <div class="flex items-center justify-between gap-4 rounded-xl border border-danger px-3 py-2 text-label text-danger">
                            <span>{{ $isOmakase ? 'Sisa dibayar di tempat' : 'Daily café, bayar di kasir' }}</span>
                            @if ($isOmakase)
                                <span class="font-medium">{{ $rupiah($reservation->remainingAmount()) }}</span>
                            @endif
                        </div>
                    @endunless

                    <form method="POST" action="{{ route('admin.check-in.store', $reservation->code) }}" class="flex flex-wrap gap-2">
                        @csrf
                        @if ($isPaid)
                            <button type="submit" name="settle" value="0" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Tandai hadir</button>
                        @else
                            <button type="submit" name="settle" value="1" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Tandai hadir &amp; lunas</button>
                            <button type="submit" name="settle" value="0" class="rounded-xl border border-espresso px-4 py-[10px] text-label text-ink transition hover:bg-surface">Hanya tandai hadir</button>
                        @endif
                    </form>
                </div>
            @elseif ($state === 'used')
                <div class="flex flex-col gap-3 rounded-2xl border border-line bg-sunken p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-display text-title font-medium text-ink">{{ $reservation->guest?->name }}</p>
                            <p class="text-caption text-ink-secondary">{{ $sessionLine }}</p>
                        </div>
                        <x-admin.status-badge tone="outline">Sudah check-in</x-admin.status-badge>
                    </div>
                    <p class="text-sm text-ink-secondary">
                        Kode ini sudah dipakai {{ $reservation->checked_in_at?->isToday() ? 'hari ini' : $reservation->checked_in_at?->locale('id')->translatedFormat('j M') }} pukul {{ $reservation->checked_in_at?->format('H:i') }}. Pastikan tamu yang sama sebelum melanjutkan.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ $detailUrl }}" class="rounded-xl border border-espresso px-4 py-[10px] text-label text-ink transition hover:bg-surface">Lihat detail reservasi</a>
                        <form method="POST" action="{{ route('admin.check-in.destroy', $reservation->code) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-xl border border-espresso px-4 py-[10px] text-label text-ink transition hover:bg-surface">Batalkan check-in</button>
                        </form>
                    </div>
                </div>
            @elseif ($state === 'not_found')
                <div class="flex flex-col gap-3 rounded-2xl border border-danger p-4">
                    <p class="font-display text-title font-medium text-danger">Kode tidak ditemukan</p>
                    <p class="text-sm text-ink-secondary">Tidak ada reservasi dengan kode {{ $code }}. Periksa kembali penulisan kode, atau cari berdasarkan nama tamu.</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="document.getElementById('admin-search').focus()" class="rounded-xl border border-espresso px-4 py-[10px] text-label text-ink transition hover:bg-sunken">Cari berdasarkan nama</button>
                        <a href="{{ route('admin.check-in.index') }}" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Coba lagi</a>
                    </div>
                </div>
            @elseif ($problem)
                <div class="flex flex-col gap-3 rounded-2xl border border-danger p-4">
                    <div>
                        <p class="font-display text-title font-medium text-danger">{{ $problem[0] }}</p>
                        @if ($reservation->guest)
                            <p class="text-caption text-ink-secondary">{{ $reservation->guest->name }} · {{ $sessionLine }}</p>
                        @endif
                    </div>
                    <p class="text-sm text-ink-secondary">{{ $problem[1] }}</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ $detailUrl }}" class="rounded-xl border border-espresso px-4 py-[10px] text-label text-ink transition hover:bg-sunken">Lihat detail reservasi</a>
                        <a href="{{ route('admin.check-in.index') }}" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Coba lagi</a>
                    </div>
                </div>
            @endif

            <p class="text-caption text-ink-secondary">Check-in hari ini · {{ $presentToday }} dari {{ $guestsToday }} tamu sudah hadir</p>
        </section>
    </div>
</x-admin-layout>
