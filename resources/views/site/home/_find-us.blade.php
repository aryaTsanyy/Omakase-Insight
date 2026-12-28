@php
    $maps = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Lavali Cluster Blok A7, Karangwangkal, Purwokerto Utara, Banyumas');
    $whatsApp = config('services.whatsapp.number') ? 'https://wa.me/'.config('services.whatsapp.number') : null;

    $faq = [
        'Do I need to book?' => 'For omakase, yes: there are only three seats per sitting. For the daily café, reserving online keeps a seat at the sharing table for you.',
        'Can I work or study here?' => 'Yes. Reserve a café seat for 1 to 4 hours. Calls happen outside, and please wear headphones for meetings.',
        'What’s the difference between the café and omakase?' => 'At the café you pick a seat at the sharing table and order from the everyday menu. Omakase is a 75-minute sitting at the bar where the brewer chooses every cup for you.',
        'Is the café open during the day on weekends?' => 'No. On Saturday and Sunday the daytime is for omakase, and the café opens from 17:00 to 20:00.',
        'How does paying for omakase work?' => 'You pay a 50% deposit online when you book, and the rest at the bar on the day. You can cancel up to 1 hour before the sitting.',
        'Dietary needs or allergies?' => 'Write them in the notes when you book, so the brewer can prepare for you.',
        'How much caffeine is in the omakase?' => 'About three cups of coffee in total. Tell us in the notes if you are sensitive to caffeine.',
        'What is the Kartu Insight?' => 'A card you earn at an omakase sitting. It gives you 15% off the café menu on every visit, with no expiry.',
        'What is the Kartu Tetangga?' => 'A card given on your first visit. Show it at the bar for one free drink from the café menu.',
        'Can I book a private omakase?' => 'You can book all three bar seats of one sitting in a single reservation. For anything else, ask us at the bar.',
    ];
@endphp

<section id="visit" class="scroll-mt-20 px-4 py-16 sm:px-6 lg:py-28">
    <div class="mx-auto max-w-[1216px]">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between" data-reveal>
            <div>
                <p class="text-overline font-bold uppercase text-ink-secondary">Find us</p>
                <h2 class="mt-4 font-serif text-[40px] leading-[1.05] tracking-[-0.01em] text-ink sm:text-[56px]">Come straight in.</h2>
            </div>
            <address class="max-w-[340px] text-base not-italic text-ink-secondary">Lavali Cluster, Blok A7, Karangwangkal, Purwokerto Utara, Banyumas, Jawa Tengah.</address>
        </div>

        <div class="mt-12 grid gap-12 lg:mt-16 lg:grid-cols-2 lg:gap-16" data-reveal=":scope > div">
            <div>
                <dl class="text-sm">
                    @foreach ([
                        'Building' => 'Shared with Potara Studio, own room',
                        'Getting in' => 'Pick a seat online, 1–4 hours',
                        'Omakase' => 'Arrive on time, seat held 10 min',
                    ] as $label => $value)
                        <div class="flex justify-between gap-6 border-b border-line py-4 first:pt-0">
                            <dt class="text-ink-secondary">{{ $label }}</dt>
                            <dd class="text-right text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-site.button :href="$maps" variant="primary" target="_blank" rel="noopener">Open in Google Maps ↗</x-site.button>
                    @if ($whatsApp)
                        <x-site.button :href="$whatsApp" target="_blank" rel="noopener">WhatsApp us ↗</x-site.button>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-overline font-bold uppercase text-ink-secondary">Hours</h3>
                <dl class="mt-4">
                    @foreach ([
                        ['Daily café', 'Monday–Friday', '08:00–19:00'],
                        ['Daily café', 'Saturday & Sunday', '17:00–20:00'],
                        ['Omakase · booking', 'Saturday & Sunday, three sittings', '10:00–16:15'],
                        ['Delivery', 'ShopeeFood · GrabFood', 'Coming soon'],
                    ] as [$name, $days, $time])
                        <div class="flex items-center justify-between gap-6 border-b border-line py-4 first:pt-0">
                            <dt>
                                <span class="block text-label font-medium text-ink">{{ $name }}</span>
                                <span class="text-label text-ink-secondary">{{ $days }}</span>
                            </dt>
                            <dd class="text-right font-serif text-[28px] leading-none text-ink sm:text-[32px]">{{ $time }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>

        {{-- Peta ilustrasi (Figma 219:1646), tombolnya membuka Google Maps --}}
        <div class="relative mt-14 h-[340px] overflow-hidden rounded-[32px] border border-line bg-sunken sm:h-[380px]" data-map data-reveal>
            <svg class="absolute inset-0 size-full" viewBox="0 0 1216 380" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
                <path class="stroke-page" stroke-width="26" d="M0 133h1216" />
                <path class="stroke-page" stroke-width="18" d="M0 259h1216M769 0v380M538 0l82 259" />
                <path class="stroke-page" stroke-width="22" d="M311 0v380" />
                <circle class="fill-espresso" cx="608" cy="184" r="14" />
                <circle class="fill-page" cx="608" cy="184" r="5" />
            </svg>
            <div class="absolute bottom-20 left-4 rounded-[32px] border border-line bg-page px-6 py-5 sm:bottom-8 sm:left-8">
                <p class="text-overline font-bold uppercase text-ink-secondary">Omakase Insight</p>
                <p class="mt-2 font-display text-xl font-medium text-ink sm:text-title">Lavali Cluster, Blok A7</p>
                <p class="mt-1 text-sm text-ink-secondary">Karangwangkal, Purwokerto Utara</p>
            </div>
            <x-site.button :href="$maps" variant="primary" target="_blank" rel="noopener" class="absolute bottom-4 right-4 sm:bottom-8 sm:right-8">Open in Maps</x-site.button>
        </div>

        <div class="mt-16 lg:mt-20">
            <h3 class="text-overline font-bold uppercase text-ink-secondary">Good to know</h3>
            <div class="mt-4" data-reveal="details">
                @foreach ($faq as $question => $answer)
                    <details class="group border-b border-line">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-6 font-serif text-[26px] leading-[1.1] text-ink transition hover:opacity-70 sm:text-[32px] [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <span class="font-sans text-xl font-light transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="max-w-[720px] pb-7 text-base text-ink-secondary">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>
