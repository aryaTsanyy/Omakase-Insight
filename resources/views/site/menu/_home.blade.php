{{-- Coffee & Menu Section (Jani, Editorial Design) --}}
<div class="mx-auto max-w-[1392px]">
    <div class="grid gap-12 lg:grid-cols-12 lg:gap-16 items-start">
        {{-- Left Column: Editorial Identity & Intro --}}
        <div class="lg:col-span-5 flex flex-col gap-6 sticky lg:top-28">
            <div class="inline-flex items-center gap-2">
                <span class="size-2 rounded-full bg-espresso"></span>
                <span class="text-overline font-bold uppercase tracking-wider text-ink-secondary">Coffee &amp; Share Insight</span>
            </div>
            <h2 class="font-display text-4xl font-light text-ink sm:text-5xl leading-tight">Our Curated Menu</h2>
            <p class="text-base text-ink-secondary leading-relaxed font-light">
                A small coffee room for eight. Crafted with precision, our seasonal omakase courses and everyday specialty coffees bring warmth and deep flavor notes to every cup.
            </p>
            <div class="hidden lg:block pt-4">
                <div class="rounded-3xl border border-line bg-surface p-6 shadow-glass">
                    <p class="text-xs text-ink-secondary uppercase tracking-wider font-medium">Operating Hours</p>
                    <p class="mt-2 text-sm text-ink font-medium">Café · Mon–Fri 08:00–19:00</p>
                    <p class="text-sm text-ink font-medium">Café · Sat–Sun 17:00–20:00</p>
                    <p class="text-sm text-ink font-medium mt-1">Omakase · Sat–Sun 10:00–16:15</p>
                </div>
            </div>
        </div>

        {{-- Right Column: Menu Categories & Lists --}}
        <div class="lg:col-span-7 flex flex-col gap-12" x-data="{ tab: 'omakase' }">
            {{-- Category Pill Navigation --}}
            <div class="flex items-center gap-3 border-b border-line pb-4">
                <button 
                    type="button" 
                    @click="tab = 'omakase'"
                    :class="tab === 'omakase' ? 'bg-espresso text-ink-inverse' : 'bg-sunken text-ink hover:bg-line'"
                    class="rounded-full px-6 py-2.5 text-sm font-medium transition"
                >
                    Musim Ini (Omakase)
                </button>
                <button 
                    type="button" 
                    @click="tab = 'everyday'"
                    :class="tab === 'everyday' ? 'bg-espresso text-ink-inverse' : 'bg-sunken text-ink hover:bg-line'"
                    class="rounded-full px-6 py-2.5 text-sm font-medium transition"
                >
                    Everyday Menu
                </button>
            </div>

            {{-- Omakase Courses Tab --}}
            <div x-show="tab === 'omakase'" x-cloak class="space-y-8">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-2xl font-medium text-ink">Musim Ini (Omakase Courses)</h3>
                    <span class="text-xs text-ink-secondary">{{ $omakaseCourses->count() }} Courses</span>
                </div>

                @if ($omakaseCourses->isEmpty())
                    <p class="rounded-2xl bg-sunken p-8 text-center text-sm text-ink-secondary">Belum ada menu Musim Ini yang aktif saat ini.</p>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($omakaseCourses as $item)
                            <div class="py-6 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                <div class="space-y-1.5 max-w-xl">
                                    <div class="flex items-center gap-3">
                                        <span class="font-display text-sm text-ink-secondary">0{{ $loop->iteration }}</span>
                                        <h4 class="font-display text-xl font-medium text-ink">{{ $item->name }}</h4>
                                    </div>
                                    @php
                                        $details = collect([$item->brew_method, $item->bean_origin])->filter()->implode(' · ');
                                    @endphp
                                    @if ($details)
                                        <p class="text-xs font-medium text-espresso uppercase tracking-wider">{{ $details }}</p>
                                    @endif
                                    @if ($item->tasting_notes)
                                        <p class="text-xs text-ink-secondary italic">Notes: {{ $item->tasting_notes }}</p>
                                    @endif
                                    @if ($item->description)
                                        <p class="text-sm text-ink-secondary font-light mt-1 leading-relaxed">{{ $item->description }}</p>
                                    @endif
                                </div>
                                @if ($item->price !== null)
                                    <div class="sm:text-right shrink-0">
                                        <span class="font-display text-lg font-medium text-ink">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Everyday Menu Tab --}}
            <div x-show="tab === 'everyday'" x-cloak class="space-y-8">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-2xl font-medium text-ink">Everyday Menu</h3>
                    <span class="text-xs text-ink-secondary">{{ $everydayItems->count() }} Items</span>
                </div>

                @if ($everydayItems->isEmpty())
                    <p class="rounded-2xl bg-sunken p-8 text-center text-sm text-ink-secondary">Belum ada Everyday Menu yang aktif saat ini.</p>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($everydayItems as $item)
                            <div class="py-6 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                <div class="space-y-1.5 max-w-xl">
                                    <h4 class="font-display text-xl font-medium text-ink">{{ $item->name }}</h4>
                                    @php
                                        $details = collect([$item->brew_method, $item->bean_origin])->filter()->implode(' · ');
                                    @endphp
                                    @if ($details)
                                        <p class="text-xs font-medium text-espresso uppercase tracking-wider">{{ $details }}</p>
                                    @endif
                                    @if ($item->tasting_notes)
                                        <p class="text-xs text-ink-secondary italic">Notes: {{ $item->tasting_notes }}</p>
                                    @endif
                                    @if ($item->description)
                                        <p class="text-sm text-ink-secondary font-light mt-1 leading-relaxed">{{ $item->description }}</p>
                                    @endif
                                </div>
                                @if ($item->price !== null)
                                    <div class="sm:text-right shrink-0">
                                        <span class="font-display text-lg font-medium text-ink">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
