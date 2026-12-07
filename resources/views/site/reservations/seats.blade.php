{{--
    Wizard 02 · Take a seat (Figma: "Non-member / 02 Take a Seat (v2)", node 184:1047).
    Denah ruangan = komponen Blade room-map (three.js), status kursi diperbarui tiap 5 detik dari API.
    Status awal dari SeatStatus saat halaman dibuka; server cek ulang saat submit.
--}}
@use('App\Models\Reservation')
@use('App\Services\SeatStatus')
@php
    $max = Reservation::MAX_SEATS[Reservation::SERVICE_OMAKASE];
    $price = Reservation::OMAKASE_SEAT_PRICE;
    $oldSeats = collect(old('seats', []))->intersect($seats->where('status', SeatStatus::AVAILABLE)->pluck('code'))->values();
@endphp

<x-site-layout title="Pilih kursi" :wizard="true">
    <form
        method="POST"
        action="{{ route('site.reservations.hold', $session) }}"
        class="mx-auto flex max-w-[1440px] flex-col gap-8 px-4 pb-12 pt-8 lg:px-8"
        x-data="{
            selected: @js($oldSeats),
            max: {{ $max }},
            price: {{ $price }},
            toggle(code) {
                if (this.selected.includes(code)) { this.selected = this.selected.filter(c => c !== code); return; }
                if (this.selected.length < this.max) { this.selected.push(code); this.selected.sort(); }
            },
            rupiah(amount) { return 'Rp ' + amount.toLocaleString('id-ID'); },
        }"
    >
        @csrf
        <template x-for="code in selected" :key="code">
            <input type="hidden" name="seats[]" :value="code">
        </template>

        @include('site.reservations._steps', ['current' => 2])

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            @include('site.reservations._summary', [
                'title' => 'Omakase session',
                'date' => $session->date->locale('id')->translatedFormat('D, j M'),
                'time' => $startsAt->format('H:i').' WIB',
                'seats' => '—',
                'guests' => '0',
                'total' => 'Rp 0',
                'dp' => 'Rp 0',
                'note' => 'Sisa Rp 0 dibayar di tempat',
                'live' => [
                    'seats' => "selected.length ? selected.join(', ') : '—'",
                    'guests' => 'selected.length',
                    'total' => 'rupiah(selected.length * price)',
                    'dp' => 'rupiah(selected.length * price / 2)',
                    'note' => "'Sisa ' + rupiah(selected.length * price / 2) + ' dibayar di tempat'",
                ],
            ])

            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <div class="flex flex-col gap-2">
                    <h1 class="font-serif text-[40px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Take a seat</h1>
                    <p class="font-serif text-[40px] italic leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Eight seats in total</p>
                    <p class="text-base text-ink-secondary">Sesi Omakase hanya di Brewer Bar (B1–B3). Meja bersama (T1–T5) dipakai untuk Daily café.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-ink" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                {{-- Room Map 3D (komponen milik Arya: resources/views/components/room-map.blade.php). Klik kursi di peta
                     atau tombol cadangan → toggle(); kursi pilihan yang diambil tamu lain dilepas otomatis. --}}
                <x-room-map
                    mode="select"
                    :url="route('api.seats.omakase', $session)"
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
                <p class="text-caption text-ink-secondary">Pilih atau batalkan kursi dengan mengklik peta. Omakase maksimal 3 kursi per reservasi.</p>

                {{-- Footer --}}
                <div class="flex items-center justify-between border-t border-line pt-6">
                    <a href="{{ route('site.reservations.create', ['date' => $session->date->toDateString()]) }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali</a>
                    <button type="submit" class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90 disabled:opacity-40" :disabled="selected.length === 0">Lanjut ke data diri</button>
                </div>
            </div>
        </div>
    </form>
</x-site-layout>
