{{-- Homepage (Arya). Isi tiap section mengikuti Figma page "Page" → "0 · Homepage". --}}
<x-site-layout>
    <section class="mx-auto flex min-h-[70vh] max-w-[1392px] flex-col justify-end px-6 pb-16 pt-24">
        <p class="text-overline font-bold uppercase text-ink-secondary">Coffee &amp; share insight</p>
        <h1 class="mt-4 font-display text-h1 font-light text-ink sm:text-hero">Omakase Insight</h1>
        <p class="mt-6 max-w-xl text-lg font-light text-ink-secondary">A small coffee room for eight.</p>
    </section>

    {{-- Coffee & Menu (Jani): di-render di section #cafe agar sesuai navigasi "Café & menu", dengan menjaga anchor #omakase untuk kompatibilitas wizard/link lain. --}}
    <section id="cafe" class="scroll-mt-24 border-t border-line px-6 py-16">
        @includeIf('site.menu._home')
    </section>

    {{-- Jadwal & Sesi (Rafi): partial site/schedule/_home.blade.php --}}
    <section id="schedule" class="scroll-mt-24 border-t border-line px-6 py-16">
        @includeIf('site.schedule._home')
    </section>

    {{-- Anchor #omakase dipertahankan untuk kompatibilitas tautan reservasi/external agar tetap mendarat mulus ke area menu --}}
    <section id="omakase" class="scroll-mt-24"></section>

    {{-- Ulasan (Seyla): partial site/reviews/_home.blade.php --}}
    <section id="reviews" class="scroll-mt-24 border-t border-line px-6 py-16">
        @includeIf('site.reviews._home')
    </section>

    <section id="work-here" class="scroll-mt-24 border-t border-line px-6 py-16"></section>
</x-site-layout>
