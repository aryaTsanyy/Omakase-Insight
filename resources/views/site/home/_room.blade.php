{{-- The Room: delapan kursi + status kursi langsung (isi kartu: _live, dimuat ulang tiap 30 detik dari route site.live) --}}
<section class="bg-sunken px-4 py-16 sm:px-6 lg:py-[120px]">
    <div class="mx-auto max-w-[1216px]">
        <p class="text-overline font-bold uppercase text-ink-secondary">The room</p>
        <h2 class="mt-12 font-serif text-[56px] leading-none tracking-[-0.01em] text-ink sm:text-[88px]">
            Eight seats. <em class="block pl-8 sm:pl-24">Never more.</em>
        </h2>

        <div class="mt-12 grid items-start gap-12 lg:grid-cols-2 lg:gap-16">
            <div>
                <p class="max-w-[540px] font-serif text-[32px] leading-[1.3] text-ink sm:text-[44px]">Small on purpose: the brewer knows your name by the second cup.</p>
                <dl class="mt-8 flex flex-wrap gap-x-12 gap-y-6">
                    @foreach (['Seats in total' => 8, 'At the long counter' => 5, 'At the bar' => 3] as $label => $count)
                        <div class="flex flex-col-reverse gap-1">
                            <dt class="text-overline font-bold uppercase text-ink-secondary">{{ $label }}</dt>
                            <dd class="font-serif text-[56px] leading-none text-ink">{{ $count }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-site.button href="#visit">Find us →</x-site.button>
                    <x-site.button :href="route('site.reservations.create')" variant="primary">Book omakase</x-site.button>
                </div>
            </div>

            <div
                class="rounded-[32px] border border-line bg-page p-6 sm:p-8"
                x-data
                x-init="setInterval(async () => {
                    if (document.hidden) return;
                    const response = await fetch(@js(route('site.live'))).catch(() => null);
                    if (response?.ok) $el.innerHTML = await response.text();
                }, 30000)"
            >
                @include('site.home._live')
            </div>
        </div>
    </div>
</section>
