{{--
    Tambah reservasi oleh admin (walk-in / telepon). Figma hanya punya tombol "Tambah reservasi" di Daftar Reservasi
    (96:1714), jadi form ini mengikuti gaya form dan drawer admin yang sudah ada.
    Kursi Omakase: status per sesi dari server ($sessions). Kursi Daily café: dicek langsung ke api.seats.cafe saat
    tanggal/jam/durasi berubah. Server tetap mengecek ulang kursi di dalam transaksi saat disimpan.
--}}
@use('App\Models\Reservation')
@php
    $field = 'w-full rounded-xl border border-espresso/60 bg-sunken px-[14px] py-[10px] text-sm text-ink placeholder:text-ink-secondary focus:border-espresso focus:ring-espresso/30';
    $label = 'text-caption text-ink-secondary';
    $state = [
        'service' => old('service_type', $sessions->isNotEmpty() ? Reservation::SERVICE_OMAKASE : Reservation::SERVICE_DAILY_CAFE),
        'sessionId' => (int) old('omakase_session_id', $sessions->first()['id'] ?? 0),
        'seats' => array_values((array) old('seats', [])),
        'date' => old('date', $cafeDefaults['date']),
        'start' => old('start', $cafeDefaults['start']),
        'hours' => (int) old('hours', $cafeDefaults['hours']),
        'payment' => old('payment', 'paid'),
    ];
@endphp

<x-admin-layout group="operasional" page="Tambah reservasi" title="Tambah reservasi">
    <section
        class="mt-2 max-w-4xl rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass sm:p-6"
        x-data="adminReservationForm(@js($state), @js($sessions), @js(route('api.seats.cafe')))"
        x-init="init()"
    >
        <a href="{{ route('admin.reservations.index') }}" class="text-caption text-ink-secondary hover:text-ink">← Kembali ke Daftar reservasi</a>
        <h1 class="mt-2 font-display text-title font-medium text-ink">Tambah reservasi</h1>
        <p class="mt-0.5 text-caption text-ink-secondary">Untuk tamu walk-in atau yang memesan lewat telepon. Reservasi langsung terkonfirmasi.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">
                @foreach ($errors->unique() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.reservations.store') }}" class="mt-6 flex flex-col gap-6">
            @csrf
            <input type="hidden" name="service_type" :value="service">

            {{-- 1. Layanan --}}
            <fieldset class="flex flex-col gap-2">
                <legend class="text-label font-medium text-ink">Layanan</legend>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    @foreach ([Reservation::SERVICE_OMAKASE => 'Bar B1–B3 · Rp 125.000 per kursi', Reservation::SERVICE_DAILY_CAFE => 'Meja bersama T1–T5 · bayar di tempat'] as $value => $hint)
                        <button
                            type="button"
                            @click="switchService('{{ $value }}')"
                            :aria-pressed="(service === '{{ $value }}').toString()"
                            :class="service === '{{ $value }}' ? 'border-espresso bg-espresso text-ink-inverse' : 'border-line bg-surface text-ink hover:bg-sunken'"
                            class="flex flex-col items-start gap-1 rounded-[14px] border px-4 py-3 text-left transition"
                        >
                            <span class="text-label font-medium">{{ Reservation::SERVICE_LABELS[$value] }}</span>
                            <span class="text-caption opacity-80">{{ $hint }}</span>
                        </button>
                    @endforeach
                </div>
            </fieldset>

            {{-- 2. Waktu --}}
            <fieldset class="flex flex-col gap-2">
                <legend class="text-label font-medium text-ink">Waktu</legend>

                <div x-show="service === 'omakase'" class="mt-2 flex flex-col gap-1.5">
                    <label for="omakase_session_id" class="{{ $label }}">Sesi Omakase</label>
                    @if ($sessions->isEmpty())
                        <p class="rounded-xl bg-sunken px-4 py-3 text-sm text-ink-secondary">Belum ada sesi Omakase yang buka 30 hari ke depan. Buka sesi di Jadwal dan Kuota.</p>
                    @else
                        <select id="omakase_session_id" name="omakase_session_id" x-model.number="sessionId" @change="seats = []" :disabled="service !== 'omakase'" class="{{ $field }} sm:max-w-sm">
                            @foreach ($sessions as $session)
                                <option value="{{ $session['id'] }}">{{ $session['label'] }} · sisa {{ collect($session['seats'])->filter(fn ($status) => $status === 'available')->count() }} kursi</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div x-show="service === 'daily_cafe'" x-cloak class="mt-2 grid gap-3 sm:grid-cols-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="date" class="{{ $label }}">Tanggal</label>
                        <input id="date" type="date" name="date" x-model="date" @change="loadCafeSeats()" min="{{ now()->toDateString() }}" :disabled="service !== 'daily_cafe'" class="{{ $field }}">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="start" class="{{ $label }}">Jam mulai</label>
                        <select id="start" name="start" x-model="start" @change="loadCafeSeats()" :disabled="service !== 'daily_cafe'" class="{{ $field }}">
                            @foreach ($startTimes as $time)
                                <option value="{{ $time }}">{{ $time }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="hours" class="{{ $label }}">Durasi</label>
                        <select id="hours" name="hours" x-model.number="hours" @change="loadCafeSeats()" :disabled="service !== 'daily_cafe'" class="{{ $field }}">
                            @foreach (range(1, 4) as $hours)
                                <option value="{{ $hours }}">{{ $hours }} jam</option>
                            @endforeach
                        </select>
                    </div>
                    <p x-show="cafeMessage" x-text="cafeMessage" class="text-caption text-danger sm:col-span-3"></p>
                </div>
            </fieldset>

            {{-- 3. Kursi --}}
            <fieldset class="flex flex-col gap-2">
                <legend class="text-label font-medium text-ink">Kursi <span class="font-normal text-ink-secondary" x-text="'· maksimal ' + max()"></span></legend>
                <div class="mt-2 flex flex-wrap gap-3">
                    <template x-for="code in codes()" :key="service + code">
                        <label
                            :class="{
                                'border-espresso bg-espresso text-ink-inverse': seats.includes(code),
                                'border-line bg-sunken text-ink-disabled line-through cursor-not-allowed': ! seats.includes(code) && ! isFree(code),
                                'border-espresso/60 bg-surface text-ink hover:bg-sunken cursor-pointer': ! seats.includes(code) && isFree(code),
                            }"
                            class="flex h-11 min-w-[64px] items-center justify-center rounded-xl border px-4 text-label font-medium transition"
                        >
                            <input type="checkbox" name="seats[]" class="sr-only" :value="code" x-model="seats" :disabled="! isFree(code) || (! seats.includes(code) && seats.length >= max())">
                            <span x-text="code"></span>
                        </label>
                    </template>
                </div>
                <p class="text-caption text-ink-secondary">Kursi bercoret sudah terisi atau ditahan tamu lain.</p>
            </fieldset>

            {{-- 4. Data tamu --}}
            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-2 text-label font-medium text-ink">Data tamu</legend>
                <div class="flex flex-col gap-1.5">
                    <label for="name" class="{{ $label }}">Nama lengkap</label>
                    <input id="name" name="name" type="text" maxlength="100" required value="{{ old('name') }}" autocomplete="off" @class([$field, 'border-danger' => $errors->has('name')])>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="phone" class="{{ $label }}">Nomor WhatsApp</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" required value="{{ old('phone') }}" placeholder="08xx atau +62" autocomplete="off" @class([$field, 'border-danger' => $errors->has('phone')])>
                    <p class="text-caption text-ink-secondary">Nomor yang sudah ada di Data Tamu memakai data tamu itu.</p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="email" class="{{ $label }}">Email (opsional)</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="off" @class([$field, 'border-danger' => $errors->has('email')])>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="notes" class="{{ $label }}">Catatan (opsional)</label>
                    <input id="notes" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" placeholder="Alergi, preferensi, dll." autocomplete="off" class="{{ $field }}">
                </div>
            </fieldset>

            {{-- 5. Pembayaran dan kehadiran --}}
            <fieldset class="flex flex-col gap-3">
                <legend class="text-label font-medium text-ink">Pembayaran</legend>
                <div x-show="service === 'omakase'" class="mt-2 grid gap-3 sm:grid-cols-2">
                    @foreach ($payments as $value => $paymentLabel)
                        <label class="flex cursor-pointer items-start gap-3 rounded-[14px] border border-line bg-surface px-4 py-3 has-[:checked]:border-espresso has-[:checked]:bg-sunken">
                            <input type="radio" name="payment" value="{{ $value }}" x-model="payment" :disabled="service !== 'omakase'" class="mt-0.5 text-espresso focus:ring-espresso">
                            <span class="flex flex-col">
                                <span class="text-label font-medium text-ink">{{ $paymentLabel }}</span>
                                <span class="text-caption text-ink-secondary" x-text="'{{ $value }}' === 'paid' ? 'Diterima ' + rupiah(total()) : 'Diterima ' + rupiah(total() / 2) + ', sisa ' + rupiah(total() / 2)"></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p x-show="service === 'daily_cafe'" x-cloak class="mt-2 rounded-xl bg-sunken px-4 py-3 text-sm text-ink-secondary">Daily café tanpa DP: pesan menu dan bayar di tempat.</p>

                <label class="flex items-center gap-3 text-sm text-ink">
                    <input type="hidden" name="walk_in" value="0">
                    <input type="checkbox" name="walk_in" value="1" @checked(old('walk_in')) class="rounded border-espresso/60 text-espresso focus:ring-espresso">
                    Tamu sudah datang (walk-in), tandai hadir sekarang
                </label>
            </fieldset>

            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                <button type="submit" class="rounded-xl bg-espresso px-5 py-[11px] text-label font-medium text-ink-inverse transition hover:opacity-90 disabled:opacity-40" :disabled="seats.length === 0">Simpan reservasi</button>
                <a href="{{ route('admin.reservations.index') }}" class="rounded-xl border border-espresso px-5 py-[10px] text-label text-ink transition hover:bg-sunken">Batal</a>
                <p class="text-caption text-ink-secondary" x-show="seats.length > 0" x-text="seats.length + ' kursi · ' + (service === 'omakase' ? rupiah(total()) : 'bayar di tempat')"></p>
            </div>
        </form>
    </section>

    <script>
        function adminReservationForm(state, sessions, cafeUrl) {
            return {
                ...state,
                sessions,
                cafeStatus: {},
                cafeMessage: '',
                init() {
                    if (this.service === 'daily_cafe') this.loadCafeSeats(true);
                },
                switchService(service) {
                    if (this.service === service) return;
                    this.service = service;
                    this.seats = [];
                    if (service === 'daily_cafe') this.loadCafeSeats();
                },
                codes() {
                    return this.service === 'omakase' ? ['B1', 'B2', 'B3'] : ['T1', 'T2', 'T3', 'T4', 'T5'];
                },
                max() {
                    return this.service === 'omakase' ? 3 : 5;
                },
                isFree(code) {
                    if (this.service === 'omakase') {
                        const session = this.sessions.find((item) => item.id === this.sessionId);
                        return session ? session.seats[code] === 'available' : false;
                    }
                    // Kursi yang tidak diketahui (mis. jam yang sedang berjalan) dianggap bebas; server mengecek ulang.
                    return ! ['booked', 'held'].includes(this.cafeStatus[code]);
                },
                total() {
                    return this.service === 'omakase' ? this.seats.length * {{ Reservation::OMAKASE_SEAT_PRICE }} : 0;
                },
                rupiah(amount) {
                    return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
                },
                async loadCafeSeats(keepSelection = false) {
                    if (! keepSelection) this.seats = [];
                    this.cafeMessage = '';
                    this.cafeStatus = {};
                    if (! this.date || ! this.start) return;

                    const response = await fetch(cafeUrl + '?' + new URLSearchParams({ date: this.date, start: this.start, hours: this.hours }), { headers: { Accept: 'application/json' } });
                    if (! response.ok) return;

                    const json = await response.json();
                    if (json.visit && ! json.visit.is_open) {
                        this.cafeMessage = 'Café tutup di sebagian jam itu. Pilih jam mulai atau durasi lain.';
                    }
                    this.cafeStatus = Object.fromEntries(json.data.map((seat) => [seat.code, seat.status]));
                },
            };
        }
    </script>
</x-admin-layout>
