{{-- Popup check-in: dibuka dari tautan data-check-in atau tombol C, isinya sama dengan halaman Check-in --}}
<x-dialog name="check-in" label="Check-in tamu" focusable>
    <div
        class="relative flex min-h-0 flex-col gap-4 overflow-y-auto p-6"
        x-data="checkIn(@js(route('admin.check-in.index')))"
        x-init="$watch('show', (open) => open ? opened() : closed())"
        @click="follow($event)"
        @submit.prevent="submit($event)"
    >
        <div class="flex flex-col gap-1">
            <h2 class="pr-10 font-display text-title font-medium text-ink">Check-in tamu</h2>
            <p class="text-sm text-ink-secondary">Ketik kode pass dari tiket, atau pilih nama tamunya.</p>
        </div>

        @include('admin.check-in._form', ['code' => null, 'state' => null])

        <div x-ref="result" class="-mx-1 min-h-[72px] overflow-hidden px-1 transition-opacity" :class="busy && 'pointer-events-none opacity-60'" :aria-busy="busy.toString()" aria-live="polite">
            <p class="text-sm text-ink-secondary">Memuat tamu hari ini…</p>
        </div>

        <button type="button" @click="$dispatch('close')" class="absolute right-4 top-4 flex size-9 items-center justify-center rounded-full text-title text-ink-secondary transition hover:bg-sunken hover:text-ink" aria-label="Tutup">×</button>
    </div>
</x-dialog>
