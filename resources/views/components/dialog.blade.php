{{--
    Dialog tengah layar dengan gaya admin (sudut membulat, latar redup krem, fade + scale halus).
    Event sama seperti <x-modal> dan <x-slide-over>: $dispatch('open-modal', 'nama'), $dispatch('close-modal', 'nama'), $dispatch('close').
    Isi slot sebaiknya kolom flex (header, isi yang bisa di-scroll, footer) agar dialog panjang tidak terpotong.
--}}
@props([
    'name',
    'show' => false,
    'maxWidth' => 'lg',
    'label' => null,
])

@php
    $maxWidthClass = [
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ][$maxWidth];
@endphp

<div
    data-motion
    x-data="{
        show: @js($show),
        focusables() {
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$refs.card.querySelectorAll(selector)]
                .filter(el => ! el.hasAttribute('disabled') && el.offsetParent !== null)
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1 },
    }"
    x-init="
        $watch('show', value => {
            if (value) {
                document.body.classList.add('overflow-y-hidden');
                {{ $attributes->has('focusable') ? 'setTimeout(() => firstFocusable()?.focus(), 100);' : '' }}
            } else {
                document.body.classList.remove('overflow-y-hidden');
            }
        });
        if (show) { document.body.classList.add('overflow-y-hidden'); }
    "
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab="if (show) { $event.preventDefault(); $event.shiftKey ? prevFocusable()?.focus() : nextFocusable()?.focus() }"
    x-show="show"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
    style="display: {{ $show ? 'flex' : 'none' }};"
    role="dialog"
    aria-modal="true"
    @if ($label) aria-label="{{ $label }}" @endif
>
    <div
        x-show="show"
        x-on:click="show = false"
        class="absolute inset-0 bg-inverse/25 backdrop-blur-[1px]"
        x-transition:enter="transition-opacity ease-soft duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    ></div>

    <div
        x-ref="card"
        x-show="show"
        class="relative flex max-h-full w-full {{ $maxWidthClass }} min-h-0 flex-col overflow-hidden rounded-[24px] border border-line bg-surface text-left shadow-glass-lg"
        x-transition:enter="transition ease-soft duration-300"
        x-transition:enter-start="opacity-0 translate-y-2 scale-[0.97]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-[0.97]"
    >
        {{ $slot }}
    </div>
</div>
