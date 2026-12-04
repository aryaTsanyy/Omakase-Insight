<x-admin-layout group="dashboard" title="Dashboard">
    <section class="relative mt-4 overflow-hidden rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass">
        <h1 class="font-display text-title font-medium text-ink">Ringkasan hari ini</h1>
        <p class="mt-0.5 text-caption text-ink-secondary">{{ now()->translatedFormat('l, d F Y') }}</p>
        <p class="mt-6 text-sm text-ink-secondary">Kartu ringkasan, peta kursi 3D, dan grafik omzet akan diisi saat fitur Reservasi selesai.</p>
    </section>
</x-admin-layout>
