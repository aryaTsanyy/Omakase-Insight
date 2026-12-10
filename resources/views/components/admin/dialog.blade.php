{{--
    Dialog admin (Figma: "Dialog / Jadikan member" 154:4341, "Dialog / Nonaktifkan akun" 155:4602).
    Buka dengan $dispatch('open-dialog', 'nama'); tutup dengan Esc, klik scrim, atau $dispatch('close-dialog').
    :show="true" membuka dialog saat halaman dimuat (misalnya setelah validasi gagal).
--}}
@props(['name', 'title', 'show' => false])

<div
    x-data="{ open: @js((bool) $show) }"
    x-on:open-dialog.window="if ($event.detail === @js($name)) { open = true; $nextTick(() => $refs.panel.querySelector('input:not([type=hidden]), textarea, button')?.focus()) }"
    x-on:close-dialog.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="dialog-{{ $name }}-title"
>
    <div class="fixed inset-0 bg-[rgba(43,36,31,0.28)]" x-show="open" x-transition.opacity.duration.200ms @click="open = false" aria-hidden="true"></div>

    <div
        x-ref="panel"
        x-show="open"
        x-transition:enter="transition duration-300 ease-out"
        x-transition:enter-start="scale-95 opacity-0"
        x-transition:enter-end="scale-100 opacity-100"
        x-transition:leave="transition duration-200 ease-in"
        x-transition:leave-start="scale-100 opacity-100"
        x-transition:leave-end="scale-95 opacity-0"
        {{ $attributes->class('relative w-full max-w-[560px] rounded-[24px] border border-line bg-surface p-7 shadow-glass-lg') }}
    >
        <h2 id="dialog-{{ $name }}-title" class="font-display text-title font-medium text-ink">{{ $title }}</h2>
        {{ $slot }}
    </div>
</div>
