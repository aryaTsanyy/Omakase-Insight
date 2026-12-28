{{-- The Room: denah 3D memuat status kursi tiap 15 detik, ringkasan di sampingnya memakai jawaban yang sama --}}
<section class="bg-sunken px-4 py-16 sm:px-6 lg:py-28">
    <div class="mx-auto max-w-[1216px]">
        <x-site.heading overline="The room" title="Eight seats." italic="Never more.">
            Small on purpose: the brewer knows your name by the second cup.
        </x-site.heading>

        <div
            class="mt-12 grid overflow-hidden rounded-[32px] border border-line bg-page lg:mt-16 lg:grid-cols-[minmax(0,1fr)_360px]"
            x-data="{ live: @js($live) }"
            @room-map-payload="live = $event.detail"
            data-reveal
        >
            <div class="flex flex-col justify-center gap-6 p-4 sm:p-8">
                <x-room-map class="!bg-transparent !p-0" :url="route('site.live')" :seats="$live['data']" :interval="15000" :legend="false" />

                <ul class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-label text-ink-secondary">
                    @foreach (['Free' => 'border-espresso bg-page', 'Taken' => 'border-ink-disabled bg-seat-occupied', 'Not open' => 'border-line bg-sunken'] as $label => $color)
                        <li class="flex items-center gap-2"><span class="size-3 rounded-full border-[1.5px] {{ $color }}" aria-hidden="true"></span>{{ $label }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="flex flex-col gap-8 border-t border-line p-6 sm:p-8 lg:border-l lg:border-t-0">
                <p class="text-overline font-bold uppercase text-ink-secondary">Live from the room</p>

                @foreach (['bar' => 'omakase seats free', 'table' => 'café seats free'] as $zone => $label)
                    <div class="border-b border-line pb-8">
                        <p class="flex items-end gap-3">
                            <span class="font-serif text-[64px] leading-[0.85] text-ink" x-text="live.{{ $zone }}.free + ' / ' + live.{{ $zone }}.total">{{ $live[$zone]['free'] }} / {{ $live[$zone]['total'] }}</span>
                            <span class="text-sm text-ink-secondary">{{ $label }}</span>
                        </p>
                        <p class="mt-4 text-sm text-ink-secondary" x-text="live.{{ $zone }}.text">{{ $live[$zone]['text'] }}</p>
                    </div>
                @endforeach

                <div class="mt-auto flex flex-wrap gap-3">
                    <x-site.button :href="route('site.reservations.create')" variant="primary">Book omakase</x-site.button>
                    <x-site.button href="#visit">Find us →</x-site.button>
                </div>
            </div>
        </div>
    </div>
</section>
