{{-- Penutup homepage, menyambung ke footer --}}
<section class="border-b border-white/10 bg-roast px-4 py-20 text-center text-roast-text sm:px-6 lg:py-[120px]" data-reveal=":scope > *">
    <h2 class="font-serif text-[56px] leading-none tracking-[-0.01em] sm:text-[88px]">Leave it to us.</h2>
    <p class="mx-auto mt-8 max-w-[560px] text-base text-roast-muted">Reserve a café seat any day we’re open, or book the weekend omakase.</p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
        <x-site.button href="#visit" variant="outline-light">Find us →</x-site.button>
        <x-site.button :href="route('site.reservations.create')" variant="light">Book omakase</x-site.button>
    </div>
    <p class="mt-10 text-overline font-bold uppercase text-roast-muted">Limited seats · unlimited insight</p>
</section>
