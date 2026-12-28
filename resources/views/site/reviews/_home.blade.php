{{-- What guests say di homepage (Seyla): 3 ulasan terbaru yang sudah disetujui. Section tidak tampil bila belum ada ulasan. --}}
@php
    $homeReviews = \App\Models\Review::approved()
        ->with(['user', 'reservation'])
        ->latest('approved_at')
        ->take(3)
        ->get();
@endphp

@if ($homeReviews->isNotEmpty())
    <section id="reviews" class="scroll-mt-20 border-t border-line px-4 py-16 sm:px-6 lg:py-28">
        <div class="mx-auto max-w-[1216px]">
            <x-site.heading overline="Ulasan tamu" title="What guests say">
                <a href="{{ route('site.reviews.index') }}"
                    class="text-sm text-right text-ink underline underline-offset-4 hover:opacity-70">Lihat semua
                    ulasan</a>1
            </x-site.heading>

            <div class="mt-12 grid gap-6 md:grid-cols-3 lg:mt-16">
                @foreach ($homeReviews as $review)
                    @include('site.reviews._card', [
                        'review' => $review,
                        'body' => \Illuminate\Support\Str::limit($review->body, 140),
                    ])
                @endforeach
            </div>
        </div>
    </section>
@endif
