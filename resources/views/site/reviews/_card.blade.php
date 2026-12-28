
<article class="flex h-full flex-col rounded-[40px] border border-line bg-sunken p-6">
    @include('site.reviews._stars', ['rating' => $review->rating])
    <p class="mt-4 whitespace-pre-line break-words text-base leading-normal text-ink">{{ $body ?? $review->body }}</p>
    <p class="mt-4 font-display text-title font-medium text-ink">{{ $review->display_name }}</p>
    <p class="text-caption text-ink-secondary">{{ $review->service_label }}@if ($review->visit_date) · {{ $review->visit_date->locale('id')->translatedFormat('j M Y') }}@endif</p>

    @if ($review->reply)
        <div class="mt-auto pt-4">
            <div class="rounded-3xl bg-page p-4">
                <p class="text-overline font-bold uppercase text-ink-secondary">Balasan Omakase Insight</p>
                <p class="mt-2 whitespace-pre-line break-words text-sm leading-normal text-ink">{{ $review->reply }}</p>
            </div>
        </div>
    @endif
</article>
