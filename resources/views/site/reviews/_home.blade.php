@php
    $homeReviews = \App\Models\Review::approved()
        ->with(['user', 'reservation'])
        ->latest('approved_at')
        ->take(3)
        ->get();
@endphp

@if ($homeReviews->isNotEmpty())
    <section id="reviews" class="mx-auto max-w-5xl px-4 py-12">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 class="text-2xl font-semibold text-ink">What guests say</h2>
            <a href="{{ route('site.reviews.index') }}" class="text-sm text-ink underline">Lihat semua</a>
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-3">
            @foreach ($homeReviews as $review)
                <article class="flex flex-col rounded-lg border border-line bg-white p-5">
                    <p class="text-amber-500" aria-label="Rating {{ $review->rating }} dari 5">
                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                    </p>
                    <p class="mt-3 flex-1 break-words text-ink">
                        {{ \Illuminate\Support\Str::limit($review->body, 140) }}
                    </p>
                    <p class="mt-4 text-sm font-medium text-ink">{{ $review->display_name }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endif
