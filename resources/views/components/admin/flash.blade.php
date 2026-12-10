{{--
    Banner hasil aksi admin. type "success" memakai krem + centang cokelat, "error" memakai merah (hanya untuk peringatan).
    Muncul dengan fade + geser halus (sama dengan dialog) dan bisa ditutup.
--}}
@props([
    'type' => 'success',
    'message',
])

@php
    $isError = $type === 'error';
@endphp

<div
    data-motion
    x-data="{ shown: false }"
    x-init="$nextTick(() => shown = true)"
    x-show="shown"
    x-transition:enter="transition ease-soft duration-300"
    x-transition:enter-start="opacity-0 -translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 -translate-y-1"
    role="{{ $isError ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'flex items-start gap-3 rounded-2xl border px-4 py-3 text-xs sm:text-sm',
        'border-red-200 bg-red-50 text-red-900' => $isError,
        'border-line bg-sunken text-ink' => ! $isError,
    ]) }}
>
    <span @class([
        'mt-px flex size-5 shrink-0 items-center justify-center rounded-full',
        'bg-danger text-white' => $isError,
        'bg-espresso text-ink-inverse' => ! $isError,
    ]) aria-hidden="true">
        @if ($isError)
            <svg class="size-3" viewBox="0 0 12 12" fill="none"><path d="M6 3v3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /><circle cx="6" cy="8.75" r=".85" fill="currentColor" /></svg>
        @else
            <svg class="size-3" viewBox="0 0 12 12" fill="none"><path d="M2.75 6.25l2.1 2.1 4.4-4.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
        @endif
    </span>

    <p class="min-w-0 flex-1 leading-relaxed">
        <span class="font-semibold">{{ $isError ? 'Perhatian:' : 'Berhasil:' }}</span> {{ $message }}
    </p>

    <button
        type="button"
        x-on:click="shown = false"
        class="-mr-1 shrink-0 rounded-full p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100"
        aria-label="Tutup pesan"
    >
        <svg class="size-3.5" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M3.5 3.5l7 7M10.5 3.5l-7 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
    </button>
</div>
