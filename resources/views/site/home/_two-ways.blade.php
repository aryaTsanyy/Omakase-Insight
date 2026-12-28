{{-- Dua cara menikmati ruang: Daily café atau Omakase --}}
<section class="bg-sunken px-4 py-16 sm:px-6 lg:py-28">
    <div class="mx-auto max-w-[1216px]">
        <x-site.heading title="Reserve a café seat, or" italic="book the omakase.">
            Daily café on weekdays. A small, booked omakase on weekends.
        </x-site.heading>

        <div class="mt-12 grid items-start gap-6 lg:mt-16 lg:grid-cols-2" data-reveal="article">
            <article class="rounded-[32px] border border-line bg-white/55 p-6 sm:p-10">
                <h3 class="text-overline font-bold uppercase text-ink-secondary">Daily café</h3>
                <dl class="mt-8 text-sm">
                    <div class="flex justify-between gap-6 border-b border-line pb-4">
                        <dt class="text-ink-secondary">Open</dt>
                        <dd class="text-right text-ink">Mon–Fri 08–19 · Sat–Sun 17–20</dd>
                    </div>
                </dl>
                <div class="mt-8 flex flex-wrap items-center gap-6">
                    <x-site.button href="#cafe">See the menu</x-site.button>
                    <a href="#visit" class="text-sm text-ink underline underline-offset-4 hover:opacity-70">How to find us</a>
                </div>
            </article>

            <article class="rounded-[32px] bg-roast p-6 text-roast-text sm:p-10">
                <h3 class="text-overline font-bold uppercase text-roast-muted">Omakase · booked sitting</h3>
                <dl class="mt-8 flex flex-col gap-4 text-sm">
                    <div class="flex justify-between gap-6 border-b border-white/15 pb-4">
                        <dt class="text-roast-muted">When</dt>
                        <dd class="text-right">Sat–Sun · 10:00, 12:30, 15:00</dd>
                    </div>
                    <div class="flex justify-between gap-6 border-b border-white/15 pb-4">
                        <dt class="text-roast-muted">Price</dt>
                        <dd class="text-right">{{ \App\Models\Reservation::rupiah(\App\Models\Reservation::OMAKASE_SEAT_PRICE) }} per seat</dd>
                    </div>
                </dl>
                <div class="mt-8 flex flex-wrap items-center gap-6">
                    <x-site.button href="#schedule" variant="outline-light">See sittings</x-site.button>
                    <a href="{{ route('site.reservations.create') }}" class="text-sm underline underline-offset-4 hover:opacity-80">Book a seat</a>
                </div>
            </article>
        </div>
    </div>
</section>
