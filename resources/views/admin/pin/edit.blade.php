{{--
    Ganti PIN admin. Figma tidak punya layar "Ganti PIN" sendiri, jadi kartu keypad mengikuti "Admin / 00e Lupa PIN ·
    PIN baru" (161:6017) dan "00f ulangi PIN" (161:6169), dengan langkah tambahan PIN lama di depan.
    Tiga langkah di satu form: PIN lama → PIN baru → ulangi. Bisa diketik dengan keypad atau keyboard fisik.
    Bila server menolak (mis. PIN lama salah), form mulai lagi dari langkah yang salah dan pesan error tampil.
--}}
@php
    $startStep = $errors->has('current_pin') ? 0 : ($errors->has('pin') ? 1 : 0);
    $error = $errors->first('current_pin') ?: $errors->first('pin');
@endphp

<x-admin-layout group="dashboard" page="Ganti PIN" title="Ganti PIN">
    <div class="flex justify-center pt-6">
        <form
            method="POST"
            action="{{ route('admin.pin.update') }}"
            x-data="pinChanger({{ $startStep }}, @js($error))"
            x-ref="form"
            @keydown.window="key($event)"
            class="flex w-full max-w-[420px] flex-col items-center gap-5 rounded-[28px] border border-line bg-surface/95 px-8 py-8 shadow-glass-lg"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="current_pin" :value="values[0]">
            <input type="hidden" name="pin" :value="values[1]">
            <input type="hidden" name="pin_confirmation" :value="values[2]">

            <span class="flex size-12 items-center justify-center rounded-xl border border-line-strong text-ink" aria-hidden="true">
                <x-brand-mark class="h-[22px] w-[23px]" />
            </span>

            <div class="text-center">
                <h1 class="font-display text-title font-medium text-ink" x-text="titles[step]">Masukkan PIN lama</h1>
                <p class="mt-0.5 text-caption text-ink-secondary" x-text="'Langkah ' + (step + 1) + ' dari 3 · ' + hints[step]">Langkah 1 dari 3</p>
            </div>

            {{-- Titik PIN --}}
            <div class="flex gap-3" :class="shake && 'animate-[pin-shake_.35s_ease-in-out]'" role="status" :aria-label="values[step].length + ' dari 6 digit terisi'">
                <template x-for="index in 6" :key="index">
                    <span class="size-3.5 rounded-full border-[1.5px] border-espresso transition-colors duration-150" :class="values[step].length >= index ? 'bg-espresso' : 'bg-transparent'"></span>
                </template>
            </div>

            <p class="min-h-[18px] text-caption text-danger" role="alert" x-text="message"></p>

            {{-- Keypad --}}
            <div class="grid grid-cols-3 gap-3">
                @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $digit)
                    <button type="button" @click="press('{{ $digit }}')" class="flex h-14 w-[84px] items-center justify-center rounded-2xl border border-line bg-sunken font-display text-title text-ink transition hover:bg-line active:scale-95" aria-label="Angka {{ $digit }}">{{ $digit }}</button>
                @endforeach
                <span aria-hidden="true"></span>
                <button type="button" @click="press('0')" class="flex h-14 w-[84px] items-center justify-center rounded-2xl border border-line bg-sunken font-display text-title text-ink transition hover:bg-line active:scale-95" aria-label="Angka 0">0</button>
                <button type="button" @click="erase()" class="flex h-14 w-[84px] items-center justify-center rounded-2xl border border-line bg-sunken text-ink transition hover:bg-line active:scale-95" aria-label="Hapus satu digit">
                    <svg class="h-4 w-6" viewBox="0 0 24 16" fill="none" aria-hidden="true"><path d="M7 1h15v14H7L1 8l6-7z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M11 5l6 6M17 5l-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                </button>
            </div>

            <div class="flex items-center gap-4">
                <button type="button" x-show="step > 0" x-cloak @click="back()" class="text-label text-ink-secondary hover:text-ink">Kembali</button>
                <a href="{{ route('admin.dashboard') }}" class="text-label font-medium text-ink hover:underline">Batalkan</a>
            </div>
        </form>
    </div>

    <style>
        @keyframes pin-shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
        @media (prefers-reduced-motion: reduce) { [class*="pin-shake"] { animation: none !important; } }
    </style>

    <script>
        function pinChanger(startStep, serverError) {
            return {
                step: startStep,
                values: ['', '', ''],
                message: serverError || '',
                shake: Boolean(serverError),
                submitting: false,
                titles: ['Masukkan PIN lama', 'Buat PIN baru', 'Ulangi PIN baru'],
                hints: ['PIN yang dipakai sekarang', 'pilih 6 digit', 'ketik sekali lagi'],
                press(digit) {
                    if (this.submitting || this.values[this.step].length >= 6) return;
                    this.message = '';
                    this.values[this.step] += digit;
                    if (this.values[this.step].length === 6) setTimeout(() => this.next(), 150);
                },
                erase() {
                    this.values[this.step] = this.values[this.step].slice(0, -1);
                },
                back() {
                    this.values[this.step] = '';
                    this.step = Math.max(0, this.step - 1);
                    this.values[this.step] = '';
                },
                next() {
                    if (this.step === 1 && this.values[1] === this.values[0]) {
                        return this.fail('PIN baru harus berbeda dari PIN lama.', 1);
                    }
                    if (this.step < 2) {
                        this.step++;
                        return;
                    }
                    if (this.values[2] !== this.values[1]) {
                        return this.fail('PIN tidak sama. Ulangi PIN baru.', 2);
                    }
                    this.submitting = true;
                    this.$nextTick(() => this.$refs.form.submit());
                },
                fail(message, step) {
                    this.message = message;
                    this.values[step] = '';
                    this.shake = false;
                    this.$nextTick(() => { this.shake = true; setTimeout(() => this.shake = false, 400); });
                },
                key(event) {
                    if (event.target.closest('input, textarea, select')) return;
                    if (/^[0-9]$/.test(event.key)) { this.press(event.key); event.preventDefault(); }
                    else if (event.key === 'Backspace') { this.erase(); event.preventDefault(); }
                },
            };
        }
    </script>
</x-admin-layout>
