{{--
    Kartu "Your reservation" di kiri wizard (Figma: Reservation Summary, Device=Desktop).
    Variabel:
      - $reservation (opsional): isi otomatis dari reservasi yang sedang ditahan.
      - atau isi manual: $date, $time, $seats, $guests, $total, $dp (null = sembunyikan blok DP), $note.
      - $live (opsional): ekspresi Alpine per kolom, mis. ['seats' => "selected.join(', ')"], untuk halaman pilih kursi.
--}}
@php
    $rupiah = fn (int|float $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $live = $live ?? [];

    if (isset($reservation)) {
        $title = \App\Models\Reservation::SERVICE_LABELS[$reservation->service_type];
        $date = $reservation->date->locale('id')->translatedFormat('D, j M');
        $time = substr($reservation->start_time, 0, 5).' WIB';
        $seats = $reservation->seatCodes() ?: '—';
        $guests = (string) $reservation->guest_count;
        $isOmakase = $reservation->service_type === \App\Models\Reservation::SERVICE_OMAKASE;
        $total = $rupiah($reservation->total_amount);
        $dp = $isOmakase ? $rupiah($reservation->dp_amount) : null;
        $note = $isOmakase ? 'Sisa '.$rupiah($reservation->remainingAmount()).' dibayar di tempat' : 'Tanpa DP. Bayar di tempat.';
    }

    $rows = ['date' => ['Date', $date], 'time' => ['Time', $time], 'seats' => ['Seat', $seats], 'guests' => ['Guests', $guests]];
@endphp
<aside class="flex w-full flex-col gap-4 rounded-[40px] bg-sunken p-8 lg:sticky lg:top-24 lg:w-[420px] lg:shrink-0 lg:self-start">
    <p class="text-overline font-bold uppercase text-ink-secondary">Your reservation</p>
    <h2 class="font-serif text-[44px] leading-[1.3] tracking-[-0.22px] text-ink">{{ $title ?? 'Omakase session' }}</h2>

    <dl class="flex flex-col gap-4">
        @foreach ($rows as $key => [$label, $value])
            <div class="flex items-center justify-between gap-4 border-b border-line pb-3">
                <dt class="text-label font-medium uppercase text-ink-secondary">{{ $label }}</dt>
                <dd class="text-right text-base text-ink" @isset($live[$key]) x-text="{{ $live[$key] }}" @endisset>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="flex flex-col gap-1">
        <p class="text-overline font-bold uppercase text-ink-secondary">Total</p>
        <p class="font-serif text-[32px] leading-[1.15] text-ink" @isset($live['total']) x-text="{{ $live['total'] }}" @endisset>{{ $total }}</p>
    </div>

    @if ($dp !== null)
        <div class="flex flex-col gap-1">
            <p class="text-overline font-bold uppercase text-ink-secondary">Bayar sekarang (DP 50%)</p>
            <p class="font-serif text-[32px] leading-[1.15] text-ink" @isset($live['dp']) x-text="{{ $live['dp'] }}" @endisset>{{ $dp }}</p>
        </div>
    @endif

    <p class="text-caption text-ink-secondary" @isset($live['note']) x-text="{{ $live['note'] }}" @endisset>{{ $note }}</p>
</aside>
