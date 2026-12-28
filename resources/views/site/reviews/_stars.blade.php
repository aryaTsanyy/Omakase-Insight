<p class="flex gap-1 text-ink" role="img" aria-label="Rating {{ $rating }} dari 5">
    @for ($i = 1; $i <= 5; $i++)
        <svg class="size-[18px]" viewBox="0 0 24 24" fill="{{ $i <= $rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="m12 2.5 2.9 6.4 7 .7-5.3 4.6 1.6 6.8L12 17.4 5.8 21l1.6-6.8L2.1 9.6l7-.7L12 2.5Z" /></svg>
    @endfor
</p>
