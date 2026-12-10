{{--
    Wizard Daily café 02 · Take a seat (Figma: "v2 / Take a Seat / Daily café / Desktop", node 205:1219; mobile 206:1414).
    Room Map 3D dipakai ulang dengan API /api/cafe/seats (T1–T5, polling tiap 5 detik); kursi bar tampil pudar.
    Tidak ada hold: pilihan kursi dibawa ke langkah 03 lewat query string, server cek ulang saat konfirmasi.
    Variabel: $visit (date, start, hours), $startsAt, $endsAt, $seats (SeatStatus::forCafe).
--}}
@use('App\Models\Reservation')
@use('App\Services\SeatStatus')
@php
    $max = Reservation::MAX_SEATS[Reservation::SERVICE_DAILY_CAFE];
    $oldSeats = collect(old('seats', request('seats', [])))->intersect($seats->where('status', SeatStatus::AVAILABLE)->pluck('code'))->sort()->values();
    $timeRange = $startsAt->format('H:i').' – '.$endsAt->format('H:i').' WIB';
@endphp

<x-site-layout title="Pilih kursi Daily café" :wizard="true">
    <form
        method="GET"
        action="{{ route('site.reservations.cafe.guest') }}"
        class="mx-auto flex max-w-[1440px] flex-col gap-8 px-4 pb-12 pt-8 lg:px-8"
        x-data="{
            selected: @js($oldSeats),
            max: {{ $max }},
            toggle(code) {
                if (this.selected.includes(code)) { this.selected = this.selected.filter(c => c !== code); return; }
                if (this.selected.length < this.max) { this.selected.push(code); this.selected.sort(); }
            },
        }"
    >
        @foreach ($visit as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <template x-for="code in selected" :key="code">
            <input type="hidden" name="seats[]" :value="code">
        </template>

        @include('site.reservations._steps', ['current' => 2, 'flow' => 'cafe'])

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            @include('site.reservations._summary', [
                'title' => 'Daily café',
                'date' => $startsAt->locale('id')->translatedFormat('D, j M'),
                'time' => $timeRange,
                'seats' => '—',
                'guests' => '0',
                'total' => 'Bayar di tempat',
                'dp' => null,
                'note' => 'Tanpa DP. Pesan menu dan bayar di tempat.',
                'live' => [
                    'seats' => "selected.length ? selected.join(', ') : '—'",
                    'guests' => 'selected.length',
                ],
            ])

            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <div class="flex flex-col gap-2">
                    <h1 class="font-serif text-[40px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Take a seat</h1>
                    <p class="font-serif text-[40px] italic leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Eight seats in total</p>
                    <p class="text-base text-ink-secondary">Daily café memakai meja bersama (T1–T5). Bar Brewer (B1–B3) khusus sesi Omakase.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-ink" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <x-room-map
                    mode="select"
                    :url="route('api.seats.cafe', $visit)"
                    :seats="$seats"
                    :max="$max"
                    x-bind:data-selected="selected.join(',')"
                    x-on:room-map-toggle="toggle($event.detail.code)"
                    x-on:room-map-lost="$event.detail.codes.forEach(code => selected.includes(code) && toggle(code))"
                />

                {{-- Selected seats --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-h-[37px] flex-wrap items-center gap-3">
                        <p class="text-overline font-bold uppercase text-ink-secondary">Kursi dipilih</p>
                        <template x-for="code in selected" :key="code">
                            <button type="button" @click="toggle(code)" class="rounded-full bg-espresso px-4 py-2 text-sm text-ink-inverse" :aria-label="'Batalkan kursi ' + code" x-text="code"></button>
                        </template>
                        <p x-show="selected.length === 0" class="text-sm text-ink-secondary">Belum ada</p>
                    </div>
                    <p class="text-sm text-ink-secondary"><span x-text="selected.length">0</span> dari {{ $max }} kursi</p>
                </div>
                <p class="text-caption text-ink-secondary">Pilih atau batalkan kursi dengan mengklik peta. Daily café sampai {{ $max }} kursi per reservasi, tanpa DP.</p>

                {{-- Footer --}}
                <div class="flex items-center justify-between border-t border-line pt-6">
                    <a href="{{ route('site.reservations.cafe', $visit) }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali</a>
                    <button type="submit" class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90 disabled:opacity-40" :disabled="selected.length === 0">Lanjut ke data diri</button>
                </div>
            </div>
        </div>
    </form>
</x-site-layout>
