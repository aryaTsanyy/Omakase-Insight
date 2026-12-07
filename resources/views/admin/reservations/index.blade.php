{{--
    Daftar Reservasi admin (Figma: "Admin / Daftar Reservasi" 96:1549, empty state 157:4647).
    Klik baris membuka drawer Detail Reservasi (120:2083) lewat route admin.reservations.show; $selected = reservasi yang dibuka.
--}}
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $range = $from->locale('id')->translatedFormat('D j')
        .($from->month === $to->month ? '' : ' '.$from->locale('id')->translatedFormat('M'))
        .' – '.$to->locale('id')->translatedFormat('D j M');
    $columns = ['Tamu' => 'w-[260px]', 'Sesi' => 'w-[190px]', 'Kursi' => 'w-[90px]', 'Layanan' => 'w-[220px]', 'Dibayar' => 'w-[160px]', 'Status' => 'w-[200px]'];
@endphp

<x-admin-layout group="operasional" :page="$selected ? 'Detail reservasi' : 'Reservasi'" title="Reservasi">
    {{-- Filter chips --}}
    <nav class="flex flex-wrap gap-2" aria-label="Filter pembayaran">
        @foreach ($filters as $key => $label)
            <a
                href="{{ route('admin.reservations.index', array_filter(['filter' => $key === 'semua' ? null : $key, 'from' => $keep['from'] ?? null, 'q' => $search])) }}"
                @class([
                    'rounded-2xl border px-[14px] py-[7px] text-label font-medium transition',
                    'border-espresso bg-espresso text-ink-inverse' => $filter === $key,
                    'border-line bg-surface text-ink hover:bg-sunken' => $filter !== $key,
                ])
                @if ($filter === $key) aria-current="true" @endif
            >{{ $label }}</a>
        @endforeach
    </nav>

    <section class="mt-4 flex min-h-[652px] flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Daftar reservasi</h1>
                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-caption text-ink-secondary">
                    @if ($search)
                        <span>Hasil pencarian “{{ $search }}” · {{ $reservations->count() }} dari {{ $reservations->total() }} reservasi</span>
                        <a href="{{ route('admin.reservations.index', array_filter(['filter' => $filter === 'semua' ? null : $filter])) }}" class="underline underline-offset-2 hover:text-ink">Hapus pencarian</a>
                    @else
                        <a href="{{ route('admin.reservations.index', array_filter(['filter' => $filter === 'semua' ? null : $filter, 'from' => $from->copy()->subDays(7)->toDateString()])) }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Minggu sebelumnya">‹</a>
                        <span>{{ $range }} · {{ $reservations->count() }} dari {{ $reservations->total() }} reservasi</span>
                        <a href="{{ route('admin.reservations.index', array_filter(['filter' => $filter === 'semua' ? null : $filter, 'from' => $from->copy()->addDays(7)->toDateString()])) }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Minggu berikutnya">›</a>
                        @unless ($from->isToday())
                            <a href="{{ route('admin.reservations.index', array_filter(['filter' => $filter === 'semua' ? null : $filter])) }}" class="underline underline-offset-2 hover:text-ink">Hari ini</a>
                        @endunless
                    @endif
                </div>
            </div>

            {{-- Reservasi baru (walk-in / via telepon) dibuat lewat wizard yang sama dengan tamu. --}}
            <a href="{{ route('site.reservations.create') }}" class="rounded-xl bg-espresso px-4 py-[9px] text-label font-medium text-ink-inverse transition hover:opacity-90">Tambah reservasi</a>
        </div>

        @if (session('success') && ! $selected)
            <p class="rounded-xl border border-success/40 bg-success/10 px-4 py-3 text-sm text-ink" role="status">{{ session('success') }}</p>
        @endif

        @if ($reservations->isEmpty())
            {{-- Empty state --}}
            <div class="flex flex-1 flex-col items-center justify-center gap-2 rounded-[14px] bg-sunken/60 px-6 py-16 text-center">
                <p class="font-display text-title font-medium text-ink">Belum ada reservasi</p>
                <p class="max-w-[420px] text-sm text-ink-secondary">
                    @if ($search)
                        Tidak ada reservasi dengan kode, nama, atau nomor “{{ $search }}”.
                    @elseif ($filter !== 'semua')
                        Tidak ada reservasi {{ strtolower($filters[$filter]) }} untuk {{ $range }}. Coba filter Semua atau minggu lain.
                    @else
                        Belum ada tamu yang memesan untuk {{ $range }}. Reservasi baru muncul di sini setelah tamu menyelesaikan wizard.
                    @endif
                </p>
            </div>
        @else
            <div class="-mx-4 flex-1 overflow-x-auto px-4">
                <table class="w-full min-w-[1000px] table-fixed text-left">
                    <thead>
                        <tr class="h-7 text-caption text-ink-secondary">
                            @foreach ($columns as $label => $width)
                                <th scope="col" class="{{ $width }} pr-4 font-normal">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservations as $reservation)
                            @php
                                [$statusLabel, $tone] = $reservation->adminStatus();
                                $isSelected = $selected?->is($reservation);
                                $href = route('admin.reservations.show', ['reservation' => $reservation->code] + $keep);
                            @endphp
                            <tr
                                @class(['h-[52px] cursor-pointer border-t border-line transition', 'bg-sunken' => $isSelected, 'hover:bg-sunken/60' => ! $isSelected])
                                onclick="window.location='{{ $href }}'"
                            >
                                <td class="truncate pr-4">
                                    <a href="{{ $href }}" class="text-label font-medium text-ink focus:underline focus:outline-none" @if ($isSelected) aria-current="true" @endif>{{ $reservation->guest?->name ?? 'Tamu belum mengisi data' }}</a>
                                    <span class="block text-caption text-ink-secondary">{{ $reservation->code }}</span>
                                </td>
                                <td class="pr-4 text-sm text-ink-secondary">{{ $reservation->date->locale('id')->translatedFormat('D j') }} · {{ substr($reservation->start_time, 0, 5) }}</td>
                                <td class="truncate pr-4 text-sm text-ink-secondary">{{ $reservation->seatCodes() ?: '—' }}</td>
                                <td class="pr-4 text-sm text-ink-secondary">{{ \App\Models\Reservation::SERVICE_LABELS[$reservation->service_type] }}</td>
                                <td class="pr-4 text-sm text-ink-secondary">{{ $reservation->paidAmount() > 0 ? $rupiah($reservation->paidAmount()) : '—' }}</td>
                                <td class="pr-4"><x-admin.status-badge :tone="$tone">{{ $statusLabel }}</x-admin.status-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-auto flex items-center justify-between gap-4 text-caption text-ink-secondary">
                <p>Menampilkan {{ $reservations->firstItem() }}–{{ $reservations->lastItem() }} dari {{ $reservations->total() }}</p>
                <div class="flex items-center gap-2">
                    @if ($reservations->onFirstPage())
                        <span class="px-1 text-ink-disabled" aria-hidden="true">‹</span>
                    @else
                        <a href="{{ $reservations->previousPageUrl() }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Halaman sebelumnya">‹</a>
                    @endif
                    <span>Halaman {{ $reservations->currentPage() }} dari {{ $reservations->lastPage() }}</span>
                    @if ($reservations->hasMorePages())
                        <a href="{{ $reservations->nextPageUrl() }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Halaman berikutnya">›</a>
                    @else
                        <span class="px-1 text-ink-disabled" aria-hidden="true">›</span>
                    @endif
                </div>
            </div>
        @endif
    </section>

    @if ($selected)
        @include('admin.reservations._drawer', ['reservation' => $selected, 'keep' => $keep])
    @endif
</x-admin-layout>
