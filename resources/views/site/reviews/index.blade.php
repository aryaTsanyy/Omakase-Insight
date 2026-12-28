{{-- What guests say (Figma: 231:2025) --}}
<x-site-layout title="Ulasan tamu" :wizard="true">
    <section class="px-4 py-12 lg:px-12">
        <p class="text-overline font-bold uppercase text-ink-secondary">Ulasan tamu</p>
        <h1 class="mt-2 font-serif text-[44px] leading-[1.05] tracking-[-0.01em] text-ink sm:text-[56px]">What guests say</h1>

        @if ($total > 0)
            <p class="mt-6 flex items-center gap-3 text-sm text-ink-secondary">
                <span class="font-serif text-[32px] leading-none text-ink">{{ number_format($average, 1, ',', '.') }}</span>
                dari 5 · {{ $total }} ulasan
            </p>
        @endif

        <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($reviews as $review)
                @include('site.reviews._card', ['review' => $review])
            @empty
                <div class="col-span-full rounded-[40px] border border-line bg-sunken p-12 text-center">
                    <p class="font-serif text-[32px] leading-[1.1] text-ink">Belum ada ulasan yang ditampilkan.</p>
                    <p class="mt-3 text-base text-ink-secondary">Jadilah tamu pertama yang bercerita tentang pengalamanmu.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $reviews->links() }}</div>

        @if (auth()->check() && ! auth()->user()->isAdmin())
            <x-site.button :href="route('site.reviews.mine')" variant="primary" class="mt-8">Tulis ulasan</x-site.button>
        @endif
    </section>
</x-site-layout>
