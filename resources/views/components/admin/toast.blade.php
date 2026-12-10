{{-- Toast admin (Figma: "Toast" 154:4639, dengan aksi 157:6279): pesan sukses session('success') di bawah tengah, hilang sendiri setelah 5 detik (8 detik kalau ada slot action, misalnya Urungkan). --}}
@props(['action' => null])
@if (session('success'))
    <div
        x-data="{ visible: true }"
        x-init="setTimeout(() => visible = false, {{ $action ? 8000 : 5000 }})"
        x-show="visible"
        x-transition.opacity.duration.300ms
        class="fixed inset-x-0 bottom-10 z-[60] flex justify-center px-4"
        role="status"
    >
        <p class="flex items-center gap-2.5 rounded-xl bg-espresso px-5 py-3 text-label font-medium text-ink-inverse shadow-glass-lg">
            <svg class="size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 8.5 6.5 12 13 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ session('success') }}
            @if ($action)
                <span class="pl-1">{{ $action }}</span>
            @endif
        </p>
    </div>
@endif
