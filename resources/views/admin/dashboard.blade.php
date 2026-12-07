<x-admin-layout group="dashboard" title="Dashboard">
    <section class="relative mt-4 overflow-hidden rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass">
        <h1 class="font-display text-title font-medium text-ink">Ringkasan hari ini</h1>
        <p class="mt-0.5 text-caption text-ink-secondary">{{ now()->translatedFormat('l, d F Y') }}</p>
        <p class="mt-6 text-sm text-ink-secondary">Kartu ringkasan dan grafik omzet akan diisi saat fitur Reservasi selesai.</p>
    </section>

    {{-- Room Map 3D (Figma: "Admin / 01b Dashboard (Room Map)"). Baca-saja, diperbarui tiap 5 detik dari admin.seats.status. --}}
    <section class="mt-4 rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-display text-title font-medium text-ink">Room Map</h2>
            <p class="rounded-full border border-line bg-page px-3 py-1 text-caption text-ink-secondary">
                @if ($mapSession)
                    Sesi Omakase {{ $mapSessionStartsAt->isToday() ? 'hari ini' : $mapSessionStartsAt->locale('id')->translatedFormat('D, j M') }} · {{ $mapSessionStartsAt->format('H:i') }}
                @else
                    Belum ada sesi Omakase terjadwal
                @endif
                · Meja bersama: sekarang
            </p>
        </div>
        <x-room-map class="mt-4" :url="route('admin.seats.status')" />
    </section>
</x-admin-layout>
