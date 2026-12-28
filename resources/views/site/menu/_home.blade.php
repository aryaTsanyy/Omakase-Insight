{{--
    Everyday menu di homepage (Jani). Variabel dari HomeController: $everydayItems (menu kategori everyday yang tampil,
    urut sort_order). Dikelompokkan per brew_method; harga ditulis dalam ribuan rupiah seperti di Figma.
--}}
@php
    $groups = $everydayItems->groupBy(fn ($item) => $item->brew_method ?: 'From the bar');
    $thousands = fn (int $price): string => rtrim(rtrim(number_format($price / 1000, 1, ',', '.'), '0'), ',');
@endphp

<div class="mx-auto max-w-[1216px]">
    <x-site.heading overline="The everyday menu" title="Order at the bar and" italic="stay as long as you like.">
        <p>Reserve a seat for 1–4 hours, then order at the bar. No deposit, pay at the café.</p>
        <dl class="mt-4 flex gap-8 text-label font-medium text-ink">
            <div class="flex flex-col-reverse">
                <dt class="mt-1 text-overline font-bold uppercase text-ink-secondary">Mon–Fri</dt>
                <dd>08:00–19:00</dd>
            </div>
            <div class="flex flex-col-reverse">
                <dt class="mt-1 text-overline font-bold uppercase text-ink-secondary">Sat–Sun</dt>
                <dd>17:00–20:00</dd>
            </div>
        </dl>
        <x-site.button :href="route('site.reservations.cafe')" class="mt-4">Reserve a seat</x-site.button>
    </x-site.heading>

    <div class="mt-12 grid items-start gap-12 lg:mt-16 lg:grid-cols-[440px_minmax(0,1fr)] lg:gap-16 xl:gap-[72px]">
        <img src="{{ asset('images/home/menu.jpg') }}" alt="Es kopi susu di atas piring kayu" width="1056" height="1296" loading="lazy" class="aspect-[440/540] w-full rounded-3xl object-cover">

        @if ($everydayItems->isEmpty())
            <p class="rounded-3xl bg-sunken p-10 text-center text-base text-ink-secondary">The everyday menu is being updated. Ask the bar what is on today.</p>
        @else
            <div>
                <div class="gap-8 sm:columns-2">
                    @foreach ($groups as $group => $items)
                        <h3 class="flex items-center gap-4 pb-1 pt-1 text-overline font-bold uppercase text-ink-secondary [break-after:avoid]">
                            {{ $group }} <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
                        </h3>
                        <ul class="mb-8">
                            @foreach ($items as $item)
                                <li class="flex break-inside-avoid items-center justify-between gap-4 border-b border-line py-4">
                                    <div>
                                        <p class="font-serif text-[32px] leading-[1.1] text-ink">{{ $item->name }}</p>
                                        @if ($item->description)
                                            <p class="mt-1 text-sm text-ink-secondary">{{ $item->description }}</p>
                                        @endif
                                    </div>
                                    @if ($item->price !== null)
                                        <p class="font-serif text-[32px] leading-none text-ink"><span class="sr-only">Rp {{ number_format($item->price, 0, ',', '.') }}</span><span aria-hidden="true">{{ $thousands($item->price) }}</span></p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
                <p class="text-label text-ink-secondary">Prices in thousand rupiah</p>
            </div>
        @endif
    </div>
</div>
