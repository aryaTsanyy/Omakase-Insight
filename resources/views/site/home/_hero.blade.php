<section class="relative isolate -mt-[72px] flex min-h-[712px] flex-col overflow-hidden bg-roast text-roast-text lg:min-h-[min(972px,100vh)]" aria-labelledby="hero-title" data-hero>
    <img src="{{ asset('images/home/hero.jpg') }}" alt="" width="1440" height="900" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover opacity-50">
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-roast/30 via-roast/40 to-roast" aria-hidden="true"></div>

    <div class="mx-auto flex w-full max-w-[1216px] flex-1 flex-col items-center justify-center px-4 pb-10 pt-[152px] text-center" data-hero-text data-hero-rise>
        <h1 id="hero-title" class="font-serif text-[64px] leading-[0.95] tracking-[-0.02em] sm:text-hero">A place to <em>pause.</em></h1>
        <p class="mt-8 max-w-[540px] text-base font-light sm:text-lg">
            A quiet coffee room for eight in Purwokerto. Reserve a seat for coffee, work or a slow chat, or join the weekend omakase.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-site.button :href="route('site.reservations.create')" variant="light">Reserve a seat</x-site.button>
            <x-site.button href="#cafe" variant="outline-light">See the menu</x-site.button>
        </div>
        <p class="mt-8 text-sm text-roast-muted">
            Sudah punya reservasi?
            <a href="{{ route('site.reservations.check') }}" class="ml-1 text-roast-text underline underline-offset-4 hover:opacity-80">Cek reservasi</a>
        </p>
    </div>

    <div class="mx-auto grid w-full max-w-[1216px] items-end gap-4 px-4 pb-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-3 lg:pb-16 xl:px-0" data-hero-rise>
        <div class="w-full rounded-3xl border border-white/15 bg-white/10 px-6 py-4 text-label leading-6 backdrop-blur-md transition-colors duration-500 hover:bg-white/20 sm:w-fit">
            <p class="font-medium">Daily café</p>
            <p class="text-roast-muted">Mon–Fri 08:00–19:00</p>
            <p class="text-roast-muted">Sat–Sun 17:00–20:00</p>
        </div>
        <div class="hidden flex-col items-center gap-3 lg:flex">
            <span class="h-12 w-px bg-roast-muted/40" aria-hidden="true" data-scroll-line></span>
            <a href="#pause" class="text-overline font-bold uppercase hover:opacity-80">Scroll to step inside</a>
        </div>
        <div class="w-full rounded-3xl border border-white/15 bg-white/10 px-6 py-4 text-label leading-6 backdrop-blur-md transition-colors duration-500 hover:bg-white/20 sm:ml-auto sm:w-fit">
            <p class="font-medium">Omakase · book ahead</p>
            <p class="text-roast-muted">Sat–Sun only</p>
            <p class="text-roast-muted">10:00 · 12:30 · 15:00</p>
        </div>
    </div>
</section>
