{{--
    Form 6 digit dengan titik + keypad (bisa juga diketik dari keyboard), terkirim sendiri setelah digit ke-6.
    Props: action, method (POST/PUT), fields (nama input berurutan; dua field = isi lalu ulangi), label (untuk pembaca
    layar), dan hints (teks kecil tiap langkah). Pesan validasi server diambil dari $errors field-field itu.
--}}
@props(['action', 'method' => 'POST', 'fields', 'label', 'hints' => []])

@php
    $error = collect($fields)->map(fn (string $field): ?string => $errors->first($field) ?: null)->filter()->first();
@endphp

<form
    method="POST"
    action="{{ $action }}"
    x-data="pinForm(@js(count($fields)), @js($error))"
    x-ref="form"
    @keydown.window="key($event)"
    class="mt-4 flex flex-col items-center"
    aria-label="{{ $label }}"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    @foreach ($fields as $index => $field)
        <input type="hidden" name="{{ $field }}" :value="values[{{ $index }}]">
    @endforeach

    <p class="sr-only">{{ $label }}</p>
    @if ($hints)
        <p class="mb-3 text-caption text-ink-secondary" x-text="@js($hints)[step]">{{ $hints[0] }}</p>
    @endif

    <div class="flex gap-3" :class="shake && 'animate-[pin-shake_.35s_ease-in-out]'" role="status" :aria-label="values[step].length + ' dari 6 digit terisi'">
        <template x-for="index in 6" :key="index">
            <span class="size-4 rounded-full border-[1.5px] transition-colors duration-150" :class="[values[step].length >= index ? 'bg-espresso' : 'bg-transparent', message ? 'border-danger' : 'border-espresso']"></span>
        </template>
    </div>
    <p class="mt-3 min-h-[18px] text-caption text-danger" role="alert" x-text="message">{{ $error }}</p>

    <div class="mt-1 grid grid-cols-3 gap-[10px]">
        @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', null, '0'] as $digit)
            @if ($digit === null)
                <span aria-hidden="true"></span>
            @else
                <button type="button" @click="press('{{ $digit }}')" class="flex h-[60px] w-[88px] items-center justify-center rounded-2xl border border-line bg-sunken font-display text-title font-medium text-ink transition hover:bg-line active:scale-95" aria-label="Angka {{ $digit }}">{{ $digit }}</button>
            @endif
        @endforeach
        <button type="button" @click="erase()" class="flex h-[60px] w-[88px] items-center justify-center rounded-2xl border border-line bg-sunken text-ink transition hover:bg-line active:scale-95" aria-label="Hapus satu digit">
            <svg class="h-[18px] w-7" viewBox="0 0 24 16" fill="none" aria-hidden="true"><path d="M7 1h15v14H7L1 8l6-7z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M11 5l6 6M17 5l-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
        </button>
    </div>
</form>

<style>
    @keyframes pin-shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
    @media (prefers-reduced-motion: reduce) { [class*="pin-shake"] { animation: none !important; } }
</style>
<script>
    function pinForm(steps, serverError) {
        return {
            step: 0,
            values: Array(steps).fill(''),
            message: serverError || '',
            shake: Boolean(serverError),
            submitting: false,
            press(digit) {
                if (this.submitting || this.values[this.step].length >= 6) return;
                this.message = '';
                this.values[this.step] += digit;
                if (this.values[this.step].length === 6) setTimeout(() => this.next(), 150);
            },
            erase() {
                this.values[this.step] = this.values[this.step].slice(0, -1);
            },
            next() {
                if (this.step < steps - 1) {
                    this.step++;
                    return;
                }
                if (steps > 1 && this.values[steps - 1] !== this.values[steps - 2]) {
                    this.values = Array(steps).fill('');
                    this.step = 0;
                    this.message = 'PIN tidak sama. Mulai lagi dari PIN baru.';
                    this.shake = true;
                    setTimeout(() => this.shake = false, 400);
                    return;
                }
                this.submitting = true;
                this.$nextTick(() => this.$refs.form.submit());
            },
            key(event) {
                if (/^[0-9]$/.test(event.key)) { this.press(event.key); event.preventDefault(); }
                else if (event.key === 'Backspace') { this.erase(); event.preventDefault(); }
            },
        };
    }
</script>
