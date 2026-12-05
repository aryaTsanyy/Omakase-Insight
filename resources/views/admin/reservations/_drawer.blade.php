{{--
    Drawer Detail Reservasi (Figma: "Admin / Detail Reservasi" 120:2083, nomor WA tidak valid 157:5436).
    Variabel: $reservation (dengan guest, seats), $keep (query daftar yang dipertahankan).
--}}
@use('App\Models\Reservation')
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    [$statusLabel, $tone] = $reservation->adminStatus();
    $isOmakase = $reservation->service_type === Reservation::SERVICE_OMAKASE;
    $isConfirmed = $reservation->status === Reservation::STATUS_CONFIRMED;
    $isPaid = $reservation->payment_status === 'paid';
    $canCancel = in_array($statusLabel, ['Menunggu', 'Lunas', 'Belum lunas'], true) && $reservation->attendance !== 'present';
    $whatsApp = $reservation->whatsAppUrl();
    $phone = \App\Models\Guest::normalizePhone($reservation->guest?->phone);
    $phoneLabel = $phone ? '+62 '.implode('-', array_filter([substr($phone, 2, 3), substr($phone, 5, 4), substr($phone, 9)])) : '—';
    $minutes = $reservation->startsAt()->diffInMinutes(\Illuminate\Support\Carbon::parse($reservation->date->toDateString().' '.$reservation->end_time));
    $duration = ! $isOmakase && $minutes % 60 === 0 ? ($minutes / 60).' jam' : $minutes.' menit';
    $closeUrl = route('admin.reservations.index', $keep);
    $query = $keep ? '?'.http_build_query($keep) : '';
@endphp

{{-- Scrim: klik di luar drawer menutup detail --}}
<a href="{{ $closeUrl }}" class="fixed inset-0 z-[45] bg-[rgba(43,36,31,0.18)]" aria-label="Tutup detail reservasi" tabindex="-1"></a>

<aside
    class="fixed inset-x-4 bottom-4 top-[124px] z-50 flex flex-col rounded-[20px] border border-line bg-surface shadow-glass-lg sm:bottom-6 sm:left-auto sm:right-6 sm:w-[420px]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="reservation-title"
    x-data="{ attendance: @js(old('attendance', $reservation->attendance)), confirming: false }"
    @keydown.escape.window="window.location = @js($closeUrl)"
>
    <div class="flex min-h-0 flex-1 flex-col gap-[10px] overflow-y-auto p-5 pb-3">
        {{-- Header --}}
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="reservation-title" class="font-display text-title font-medium text-ink">{{ $reservation->guest?->name ?? 'Tamu belum mengisi data' }}</h2>
                <p class="text-caption text-ink-secondary">Reservasi {{ $reservation->code }} · dibuat {{ $reservation->created_at->locale('id')->translatedFormat('j M, H:i') }}</p>
            </div>
            <a href="{{ $closeUrl }}" class="flex size-8 items-center justify-center rounded-full text-ink-secondary transition hover:bg-sunken hover:text-ink" aria-label="Tutup">✕</a>
        </div>

        <div class="flex flex-wrap gap-2">
            <x-admin.status-badge :tone="$tone" class="px-[10px]">{{ $statusLabel }}</x-admin.status-badge>
            @if ($isConfirmed)
                <x-admin.status-badge :tone="$reservation->attendance === 'present' ? 'outline' : 'muted'" class="px-[10px]">{{ Reservation::ATTENDANCE_LABELS[$reservation->attendance] }}</x-admin.status-badge>
            @endif
        </div>

        @if (session('success'))
            <p class="rounded-xl border border-success/40 bg-success/10 px-3 py-2 text-caption text-ink" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-danger/40 bg-danger/10 px-3 py-2 text-caption text-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Kontak tamu --}}
        <div class="flex flex-col gap-[10px] rounded-[14px] border border-line bg-sunken px-[14px] py-3">
            <p class="text-caption uppercase text-ink-secondary">Kontak tamu</p>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-label font-medium text-ink">{{ $phoneLabel }}</p>
                @if ($whatsApp)
                    <a href="{{ $whatsApp }}" target="_blank" rel="noopener" class="rounded-xl border border-espresso px-4 py-[10px] text-label text-ink transition hover:bg-surface">Hubungi via WhatsApp</a>
                @else
                    <span class="cursor-not-allowed rounded-xl border border-line px-4 py-[10px] text-label text-ink-disabled" aria-disabled="true">Hubungi via WhatsApp</span>
                @endif
            </div>
            @if ($whatsApp)
                <p class="text-caption text-ink-secondary">Pesan akan terisi otomatis dengan detail sesi {{ substr($reservation->start_time, 0, 5) }}{{ $isConfirmed && ! $isPaid && $reservation->remainingAmount() > 0 ? ' dan sisa pembayaran' : '' }}.</p>
            @elseif ($reservation->guest)
                <p class="text-caption text-danger">Nomor WhatsApp tidak valid. Periksa nomor di data tamu sebelum menghubungi.</p>
            @else
                <p class="text-caption text-ink-secondary">Tamu belum mengisi data diri di wizard.</p>
            @endif
        </div>

        {{-- Detail sesi --}}
        <div class="flex flex-col gap-1.5">
            <p class="text-caption uppercase text-ink-secondary">Detail sesi</p>
            @foreach ([
                'Layanan' => Reservation::SERVICE_LABELS[$reservation->service_type],
                'Sesi' => $reservation->date->locale('id')->translatedFormat('D j M').' · '.substr($reservation->start_time, 0, 5).' ('.$duration.')',
                'Kursi' => ($reservation->seatCodes() ?: '—').' · '.($isOmakase ? 'Brewer Bar' : 'Meja bersama'),
                'Tamu' => $reservation->guest_count.' orang',
            ] as $label => $value)
                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-ink-secondary">{{ $label }}</span>
                    <span class="text-right text-label font-medium text-ink">{{ $value }}</span>
                </div>
            @endforeach
            @if ($reservation->notes)
                <p class="rounded-xl bg-sunken px-3 py-2 text-caption text-ink-secondary">Catatan tamu: {{ $reservation->notes }}</p>
            @endif
        </div>

        {{-- Pembayaran --}}
        <div class="flex flex-col gap-1.5">
            <p class="text-caption uppercase text-ink-secondary">Pembayaran</p>
            @if ($isOmakase)
                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-ink-secondary">DP 50% via QRIS{{ $reservation->status === Reservation::STATUS_HOLD ? ' (menunggu)' : '' }}</span>
                    <span class="text-label font-medium text-ink">{{ $rupiah($reservation->dp_amount) }}</span>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-ink-secondary">{{ $isPaid ? 'Pelunasan di tempat' : 'Sisa dibayar di tempat' }}</span>
                    <span class="text-label font-medium text-ink">{{ $rupiah($reservation->remainingAmount()) }}</span>
                </div>
            @else
                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-ink-secondary">Daily café, tanpa DP</span>
                    <span class="text-label font-medium text-ink">{{ $isPaid ? 'Lunas di kasir' : 'Bayar di kasir' }}</span>
                </div>
            @endif
            @if ($isConfirmed && ! $isPaid)
                <button type="submit" form="settle-form" class="mt-1 self-start rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Tandai lunas di tempat</button>
            @endif
        </div>

        {{-- Kehadiran --}}
        @if ($isConfirmed)
            <form id="attendance-form" method="POST" action="{{ route('admin.reservations.update', $reservation->code).$query }}" class="flex flex-col gap-1.5">
                @csrf
                @method('PATCH')
                <p class="text-caption uppercase text-ink-secondary" id="attendance-label">Kehadiran</p>
                <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-labelledby="attendance-label">
                    @foreach (Reservation::ATTENDANCE_LABELS as $value => $label)
                        <label
                            class="cursor-pointer rounded-[10px] border px-3 py-2 text-center text-label font-medium transition focus-within:ring-2 focus-within:ring-espresso/40"
                            :class="attendance === @js($value) ? 'border-espresso bg-espresso text-ink-inverse' : 'border-line-strong text-ink hover:bg-sunken'"
                        >
                            <input type="radio" name="attendance" value="{{ $value }}" x-model="attendance" class="sr-only">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </form>
        @elseif ($reservation->status === Reservation::STATUS_HOLD && $statusLabel === 'Menunggu')
            <p class="rounded-xl bg-sunken px-3 py-2 text-caption text-ink-secondary">Kursi ditahan sampai {{ $reservation->hold_expires_at->format('H:i') }} sambil menunggu DP. Kehadiran bisa dicatat setelah reservasi terkonfirmasi.</p>
        @elseif ($reservation->status === Reservation::STATUS_CANCELLED)
            <p class="rounded-xl bg-sunken px-3 py-2 text-caption text-ink-secondary">Dibatalkan {{ $reservation->cancelled_by === 'admin' ? 'oleh admin' : 'oleh tamu' }} pada {{ $reservation->cancelled_at?->locale('id')->translatedFormat('j M, H:i') }}. Kursinya sudah kembali tersedia.</p>
        @endif
    </div>

    {{-- Footer --}}
    @if ($canCancel || $isConfirmed)
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-4">
            @if ($canCancel)
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-show="! confirming" @click="confirming = true" class="rounded-xl border border-danger px-4 py-[10px] text-label font-medium text-danger transition hover:bg-danger/10">Batalkan reservasi</button>
                    <template x-if="confirming">
                        <div class="flex items-center gap-2">
                            <button type="submit" form="cancel-form" class="rounded-xl bg-danger px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Ya, batalkan</button>
                            <button type="button" @click="confirming = false" class="rounded-xl px-3 py-[10px] text-label text-ink-secondary hover:bg-sunken">Tidak</button>
                        </div>
                    </template>
                </div>
            @else
                <span></span>
            @endif
            @if ($isConfirmed)
                <button type="submit" form="attendance-form" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Simpan perubahan</button>
            @endif
        </div>
        @if ($canCancel && $reservation->paidAmount() > 0)
            <p class="-mt-2 px-5 pb-4 text-caption text-ink-secondary" x-show="confirming" x-cloak>DP {{ $rupiah($reservation->paidAmount()) }} dikembalikan manual lewat WhatsApp tamu.</p>
        @endif
    @endif

    <form id="settle-form" method="POST" action="{{ route('admin.reservations.settle', $reservation->code).$query }}" class="hidden">@csrf</form>
    <form id="cancel-form" method="POST" action="{{ route('admin.reservations.cancel', $reservation->code).$query }}" class="hidden">
        @csrf
        <input type="hidden" name="confirm" value="1">
    </form>
</aside>
