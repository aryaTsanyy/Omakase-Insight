{{--
    Rekap omzet admin (Figma: "Admin / 09 Rekap Omzet" 128:2949). Angka dari reservasi terkonfirmasi menurut tanggal
    kunjungan (App\Services\RevenueRecap). Tambahan dari Figma: rentang tanggal sendiri, kolom hadir per sesi, dan
    ringkasan Daily café + kehadiran di catatan bawah.
--}}
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $period = $from->isSameMonth($to)
        ? $from->format('j').' – '.$to->locale('id')->translatedFormat('j F Y')
        : $from->locale('id')->translatedFormat('j M').' – '.$to->locale('id')->translatedFormat('j M Y');
    $maxBucket = max(1, $buckets->max(fn (array $bucket): int => $bucket['dp'] + $bucket['settled'] + $bucket['unpaid']) ?? 0);
    $stats = [
        ['DP masuk (QRIS)', $totals['dp'], $totals['dp_guests'].' tamu Omakase'],
        ['Sisa dibayar di tempat', $totals['settled'], $totals['settled_guests'].' tamu'],
        ['Belum lunas', $totals['unpaid'], $totals['unpaid_guests'].' tamu · perlu follow up'],
        ['Total potensi', $totals['potential'], $totals['seats'].' kursi Omakase'],
    ];
    $field = 'rounded-xl border border-line bg-surface px-3 py-[6px] text-label text-ink focus:border-espresso focus:ring-espresso/30';
@endphp

<x-admin-layout group="data" page="Rekap" title="Rekap omzet">
    {{-- Chip rentang + rentang sendiri --}}
    <div class="flex flex-wrap items-center gap-2">
        <nav class="flex flex-wrap gap-2" aria-label="Rentang rekap">
            @foreach ($ranges as $key => $label)
                <a href="{{ route('admin.recap', ['range' => $key]) }}"
                    @class([
                        'rounded-2xl border px-[14px] py-[7px] text-label font-medium transition',
                        'border-espresso bg-espresso text-ink-inverse' => $rangeKey === $key,
                        'border-line bg-surface text-ink hover:bg-sunken' => $rangeKey !== $key,
                    ])
                    @if ($rangeKey === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.recap') }}" class="flex flex-wrap items-center gap-2" aria-label="Rentang tanggal sendiri">
            <label for="recap-from" class="sr-only">Dari tanggal</label>
            <input id="recap-from" type="date" name="from" value="{{ $from->toDateString() }}" required @class([$field, 'border-espresso' => $rangeKey === 'custom'])>
            <span class="text-caption text-ink-secondary">–</span>
            <label for="recap-to" class="sr-only">Sampai tanggal</label>
            <input id="recap-to" type="date" name="to" value="{{ $to->toDateString() }}" required @class([$field, 'border-espresso' => $rangeKey === 'custom'])>
            <button type="submit" class="rounded-2xl border border-line bg-surface px-[14px] py-[7px] text-label font-medium text-ink transition hover:bg-sunken">Terapkan</button>
        </form>
    </div>

    @if ($errors->any())
        <p class="mt-3 rounded-xl border border-danger/40 bg-danger/10 px-4 py-2 text-sm text-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="mt-4 flex flex-col gap-4 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Rekap omzet</h1>
                <p class="mt-0.5 text-sm text-ink-secondary">{{ $period }} · dari reservasi Coffee Omakase</p>
            </div>
            <a href="{{ route('admin.recap.export', $rangeQuery) }}" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Unduh rekap</a>
        </div>

        {{-- Kartu angka --}}
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as [$label, $amount, $hint])
                <div class="rounded-[14px] border border-line bg-sunken/70 px-4 py-4">
                    <p class="text-caption text-ink-secondary">{{ $label }}</p>
                    <p class="mt-1.5 font-display text-[24px] font-medium leading-tight text-ink">{{ $rupiah($amount) }}</p>
                    <p class="mt-1 text-caption text-ink-secondary">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_380px]">
            {{-- Grafik omzet bertumpuk --}}
            <div class="rounded-[14px] border border-line p-4">
                <p class="text-label font-medium text-ink">Omzet per {{ $from->diffInDays($to) < \App\Services\RevenueRecap::DAILY_UP_TO_DAYS ? 'hari' : 'minggu (tanggal awal minggu)' }}</p>
                <div class="mt-4 overflow-x-auto">
                    <ol class="flex h-[200px] min-w-full items-end gap-2" style="min-width: {{ $buckets->count() * 40 }}px">
                        @foreach ($buckets as $bucket)
                            @php($sum = $bucket['dp'] + $bucket['settled'] + $bucket['unpaid'])
                            <li class="flex h-full flex-1 flex-col items-center justify-end gap-2" title="{{ $bucket['range'] }}: DP {{ $rupiah($bucket['dp']) }} · sisa di tempat {{ $rupiah($bucket['settled']) }} · belum lunas {{ $rupiah($bucket['unpaid']) }}">
                                <div class="flex w-full max-w-[44px] flex-col-reverse overflow-hidden rounded-md" style="height: {{ $sum > 0 ? max(4, round(160 * $sum / $maxBucket)) : 2 }}px">
                                    @if ($sum === 0)
                                        <span class="h-full bg-line"></span>
                                    @else
                                        <span class="bg-espresso" style="flex: {{ $bucket['dp'] }} 0 0"></span>
                                        <span class="bg-ink-disabled" style="flex: {{ $bucket['settled'] }} 0 0"></span>
                                        <span class="bg-danger" style="flex: {{ $bucket['unpaid'] }} 0 0"></span>
                                    @endif
                                </div>
                                <span class="whitespace-nowrap text-caption text-ink-secondary">{{ $bucket['label'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-caption text-ink-secondary">
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-espresso" aria-hidden="true"></span>DP masuk</li>
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-ink-disabled" aria-hidden="true"></span>Sisa di tempat</li>
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-danger" aria-hidden="true"></span>Belum lunas</li>
                </ul>
            </div>

            {{-- Rincian per sesi --}}
            <div class="rounded-[14px] border border-line p-4">
                <p class="text-label font-medium text-ink">Rincian per sesi · {{ $sessions->count() }} sesi</p>
                @if ($sessions->isEmpty())
                    <p class="mt-4 text-sm text-ink-secondary">Belum ada reservasi Omakase terkonfirmasi di rentang ini.</p>
                @else
                    <ul class="mt-3 flex max-h-[260px] flex-col overflow-y-auto">
                        @foreach ($sessions as $session)
                            <li class="flex items-center justify-between gap-3 border-t border-line py-2.5 text-sm first:border-t-0">
                                <span class="text-ink-secondary">{{ $session['starts_at']->locale('id')->translatedFormat('D j M') }} · {{ $session['starts_at']->format('H:i') }}</span>
                                <span class="text-right text-ink">
                                    {{ $session['seats'] }} kursi · {{ $session['present'] }} hadir ·
                                    {{ $session['unpaid'] > 0 ? 'sisa '.$rupiah($session['unpaid']) : $rupiah($session['total']) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <p class="text-caption text-ink-secondary">
            Daily café tidak memakai DP sehingga tidak masuk rekap omzet: {{ $cafe['reservations'] }} reservasi, {{ $cafe['guests'] }} kursi, {{ $cafe['present'] }} hadir.
            Kehadiran semua layanan: {{ $attendance['present'] }} dari {{ $attendance['reservations'] }} reservasi hadir, {{ $attendance['absent'] }} tidak hadir.
        </p>
    </section>
</x-admin-layout>
