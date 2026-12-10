{{--
    Panel geser dari kanan. Dibuka/ditutup dengan event yang sama seperti <x-modal>:
    $dispatch('open-modal', 'nama'), $dispatch('close-modal', 'nama'), atau $dispatch('close') dari dalam panel.
    Isi slot sebaiknya berupa kolom flex (header, isi yang bisa di-scroll, footer) agar header dan footer menempel.
--}}
@props([
    'name',
    'show' => false,
    'label' => null,
])

<div
    data-motion
    x-data="{
        show: @js($show),
        focusables() {
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$refs.panel.querySelectorAll(selector)]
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
                setTimeout(() => firstFocusable()?.focus(), 320);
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
    class="fixed inset-0 z-50"
    style="display: {{ $show ? 'block' : 'none' }};"
    role="dialog"
    aria-modal="true"
    @if ($label) aria-label="{{ $label }}" @endif
>
    {{-- Latar redup: klik untuk menutup --}}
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

    {{-- Panel: tinggi penuh layar (dengan jarak 12px), geser masuk/keluar dari kanan --}}
    <div
        x-ref="panel"
        x-show="show"
        class="absolute inset-y-0 right-0 flex w-full sm:inset-y-3 sm:right-3 sm:w-[440px]"
        x-transition:enter="transform transition ease-soft duration-300"
        x-transition:enter-start="translate-x-full sm:translate-x-[calc(100%+12px)]"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transform transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full sm:translate-x-[calc(100%+12px)]"
    >
        <div class="flex h-full w-full min-h-0 flex-col overflow-hidden bg-surface shadow-glass-lg sm:rounded-[24px] sm:border sm:border-line">
            {{ $slot }}
        </div>
    </div>
</div>
