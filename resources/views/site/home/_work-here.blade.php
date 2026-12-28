{{-- Work here (Figma: "Daily café · 1–4 hours") --}}
<section id="work-here" class="scroll-mt-20 px-4 py-16 sm:px-6 lg:py-28">
    <div class="mx-auto max-w-[1216px]">
        <x-site.heading overline="Daily café · 1–4 hours" title="Work, study," italic="or share.">
            A calm seat for the laptop, the thesis or the group project.
        </x-site.heading>

        <div class="mt-12 grid gap-10 md:grid-cols-3 lg:mt-16 lg:gap-12">
            @foreach ([
                'Work from café' => 'A quiet table, soft light and air-con. No rush.',
                'Do your assignments' => 'A quiet room where you can hear yourself think.',
                'Share together' => 'The long counter seats five, for a study group or a small catch-up.',
            ] as $title => $text)
                <div class="border-t border-line pt-7">
                    <span class="ml-3 block size-6 rounded-full border-[1.5px] border-espresso" aria-hidden="true"></span>
                    <h3 class="mt-7 font-serif text-[32px] leading-[1.1] text-ink">{{ $title }}</h3>
                    <p class="mt-3 text-base text-ink-secondary">{{ $text }}</p>
                </div>
            @endforeach
        </div>

        <x-site.button :href="route('site.reservations.cafe')" class="mt-12 lg:mt-16">Reserve a seat</x-site.button>
    </div>
</section>
