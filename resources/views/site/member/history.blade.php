{{-- Riwayat kunjungan member (Figma: 232:1998). Variabel: $reservations (paginator), $service (filter aktif atau null). --}}
@use('App\Models\Reservation')

<x-site-layout title="Riwayat kunjungan" :wizard="true">
    <div class="px-4 py-12 lg:px-12">
        <p class="text-overline font-bold uppercase text-ink-secondary">Member pass</p>
        <h1 class="mt-2 font-serif text-[44px] leading-[1.05] tracking-[-0.01em] text-ink sm:text-[56px]">Riwayat kunjungan</h1>

        <nav class="mt-6 flex flex-wrap gap-2" aria-label="Filter layanan">
            @foreach ([null => 'Semua'] + Reservation::SERVICE_LABELS as $value => $label)
                @php $isActive = (string) $service === (string) $value; @endphp
                <a
                    href="{{ route('site.member.history', array_filter(['service' => $value])) }}"
                    @if ($isActive) aria-current="true" @endif
                    @class(['rounded-full border border-espresso px-4 py-2 text-label font-medium transition', 'bg-espresso text-ink-inverse' => $isActive, 'text-ink hover:bg-sunken' => ! $isActive])
                >{{ $label }}</a>
            @endforeach
        </nav>

        <div class="mt-6 rounded-[40px] border border-line bg-sunken px-6 py-3">
            @forelse ($reservations as $reservation)
                @php [$label, $dot] = $reservation->memberStatus(); @endphp
                <div class="grid items-center gap-x-6 gap-y-1 border-b border-line py-4 last:border-b-0 md:grid-cols-[1fr_1fr_1fr_auto]">
                    <p class="text-base text-ink">{{ $reservation->date->locale('id')->translatedFormat('D, j M Y') }} · {{ substr($reservation->start_time, 0, 5) }}</p>
                    <p class="text-base text-ink">{{ Reservation::SERVICE_LABELS[$reservation->service_type] }}</p>
                    <p class="text-sm text-ink-secondary">{{ $reservation->seatPlace() }}</p>
                    <div class="mt-2 flex items-center gap-6 md:mt-0 md:min-w-[210px] md:justify-end">
                        <span class="flex items-center gap-2 rounded-full border border-line px-3 py-1 text-label font-medium text-ink"><span class="size-2 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ $label }}</span>
                        @if ($reservation->attendance === 'present' && ! $reservation->review)
                            <a href="{{ route('site.reviews.create', $reservation) }}" class="text-label font-medium text-ink underline underline-offset-2 hover:opacity-70">Tulis ulasan</a>
                        @elseif ($label === 'Mendatang')
                            <a href="{{ route('site.reservations.manage', $reservation) }}" class="text-label font-medium text-ink underline underline-offset-2 hover:opacity-70">Lihat detail</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="py-10 text-center text-base text-ink-secondary">Belum ada reservasi{{ $service ? ' '.Reservation::SERVICE_LABELS[$service] : '' }}.</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $reservations->links() }}</div>

        <a href="{{ route('site.member.pass') }}" class="mt-4 inline-block rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali ke Member Pass</a>
    </div>
</x-site-layout>
