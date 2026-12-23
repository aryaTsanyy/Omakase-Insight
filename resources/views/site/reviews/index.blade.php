<x-site-layout>
    <section class="mx-auto max-w-5xl px-4 py-8 sm:py-12">
        <h1 class="text-2xl font-semibold sm:text-3xl text-ink">What guests say</h1>

        @if ($total > 0)
            <p class="mt-2 text-stone-600">
                <span class="text-amber-500">★</span>
                {{ number_format($average, 1, ',', '.') }} dari {{ $total }} ulasan
            </p>
        @endif
        @if (auth()->check() && ! auth()->user()->isAdmin())
    <a href="{{ route('site.reviews.mine') }}"
       class="mt-4 inline-block rounded-md border border-line px-4 py-2 text-sm text-ink hover:bg-stone-50">
        Ulasan saya
    </a>
@endif
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($reviews as $review)
                <article class="flex flex-col rounded-lg border border-line bg-white p-5">
                    <p class="text-amber-500" aria-label="Rating {{ $review->rating }} dari 5">
                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                    </p>
                    <p class="mt-3 flex-1 whitespace-pre-line break-words text-stone-800">{{ $review->body }}</p>
                    <p class="mt-4 text-sm font-medium text-ink">{{ $review->display_name }}</p>
                    <p class="text-sm text-ink-secondary">
                       {{ $review->service_label }}@if ($review->visit_date), {{ $review->visit_date->locale('id')->translatedFormat('F Y') }}@endif
                    </p>

                    @if ($review->reply)
                        <div class="mt-4 rounded-md bg-stone-50 p-3 text-sm">
                            <p class="font-medium text-stone-700">Balasan Omakase Insight</p>
                            <p class="mt-1 whitespace-pre-line text-stone-700">{{ $review->reply }}</p>
                        </div>
                    @endif
                </article>
            @empty
                <div class="col-span-full rounded-lg border border-dashed border-stone-300 p-10 text-center">
    <p class="font-medium text-stone-800">Belum ada ulasan yang ditampilkan.</p>
    <p class="mt-1 text-sm text-ink-secondary">Jadilah tamu pertama yang bercerita tentang pengalamanmu.</p>
</div>
            @endforelse
        </div>

        <div class="mt-8">{{ $reviews->links() }}</div>
    </section>
</x-site-layout>
