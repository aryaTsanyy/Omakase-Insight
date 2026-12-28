@php
    $tabs = [
        'all' => 'Semua',
        'pending' => 'Menunggu',
        'approved' => 'Tampil',
        'hidden' => 'Disembunyikan',
    ];
    $badge = fn ($review): array => match (true) {
        $review->status === 'pending' => ['danger', 'Menunggu persetujuan'],
        $review->status === 'hidden' => ['muted', 'Disembunyikan'],
        filled($review->reply) => ['outline', 'Dibalas'],
        default => ['danger', 'Belum dibalas'],
    };
    $name = fn ($review): string => $review->user?->name ?? 'Member dihapus';
    $visit = fn ($review): string => ($review->visit_date ?? $review->created_at)->locale('id')->translatedFormat('D j M');
    $selected = $reviews->firstWhere('id', (int) old('review_id', request('review'))) ?? $reviews->first();
    $outlineButton = 'rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken';
    $primaryButton = 'rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90';
@endphp

<x-admin-layout group="data" page="Ulasan">
    <div class="flex flex-wrap items-center gap-2">
        <nav class="flex flex-wrap gap-2" aria-label="Status ulasan">
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('admin.reviews.index', ['tab' => $key, 'rating' => $rating]) }}"
                    @class([
                        'rounded-2xl border px-[14px] py-[7px] text-label font-medium transition',
                        'border-espresso bg-espresso text-ink-inverse' => $tab === $key,
                        'border-line bg-surface text-ink hover:bg-sunken' => $tab !== $key,
                    ])
                    @if ($tab === $key) aria-current="page" @endif
                >{{ $label }} ({{ $counts[$key] }})</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.reviews.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label for="rating" class="sr-only">Filter rating</label>
            <select id="rating" name="rating" onchange="this.form.submit()" class="rounded-2xl border-line bg-surface py-[6px] pl-[14px] pr-9 text-label font-medium text-ink focus:border-espresso focus:ring-espresso">
                <option value="">Semua bintang</option>
                @for ($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected($rating === $i)>{{ $i }} bintang</option>
                @endfor
            </select>
            <noscript><button class="{{ $outlineButton }}">Terapkan</button></noscript>
        </form>
    </div>

    <div class="mt-4 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_432px]">
        {{-- Panel / Ulasan pelanggan --}}
        <section class="flex min-w-0 flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Ulasan pelanggan</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    {{ $average ? 'Rating rata-rata '.number_format($average, 1, ',', '.').' dari ulasan yang tampil' : 'Belum ada ulasan yang tampil' }} · {{ $counts['pending'] }} menunggu persetujuan
                </p>
            </div>

            @forelse ($reviews as $review)
                @php([$tone, $statusLabel] = $badge($review))
                <a
                    href="{{ request()->fullUrlWithQuery(['review' => $review->id]) }}#detail-ulasan"
                    @class([
                        'flex flex-col gap-2 rounded-[14px] border p-[14px] transition',
                        'border-espresso bg-sunken' => $review->is($selected),
                        'border-line hover:bg-sunken/60' => ! $review->is($selected),
                    ])
                    @if ($review->is($selected)) aria-current="true" @endif
                >
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="text-label font-medium text-ink">{{ $name($review) }}</span>
                            <span class="text-sm tracking-[0.1em] text-ink" role="img" aria-label="Rating {{ $review->rating }} dari 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        </span>
                        <x-admin.status-badge :tone="$tone">{{ $statusLabel }}</x-admin.status-badge>
                    </span>
                    <span class="line-clamp-2 break-words text-sm text-ink">{{ $review->body }}</span>
                    <span class="text-caption text-ink-secondary">{{ $visit($review) }}</span>
                </a>
            @empty
                <div class="flex flex-col items-center justify-center gap-2 rounded-[14px] bg-sunken/60 px-6 py-16 text-center">
                    <p class="font-display text-title font-medium text-ink">Belum ada ulasan di sini</p>
                    <p class="max-w-[420px] text-sm text-ink-secondary">Ulasan baru dari member akan muncul di sini dan menunggu persetujuan Anda.</p>
                </div>
            @endforelse

            {{ $reviews->links() }}
        </section>

        {{-- Panel / Detail dan balasan --}}
        @if ($selected)
            <section id="detail-ulasan" class="flex min-w-0 scroll-mt-48 flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass" aria-labelledby="detail-ulasan-title">
                <div>
                    <h2 id="detail-ulasan-title" class="font-display text-title font-medium text-ink">Ulasan {{ $name($selected) }}</h2>
                    <p class="mt-1 text-sm text-ink-secondary">
                        <span class="tracking-[0.1em] text-ink" role="img" aria-label="Rating {{ $selected->rating }} dari 5">{{ str_repeat('★', $selected->rating) }}{{ str_repeat('☆', 5 - $selected->rating) }}</span>
                        · {{ $visit($selected) }} · {{ $selected->service_label }}
                    </p>
                </div>

                <p class="whitespace-pre-line break-words rounded-[14px] border border-line bg-sunken p-[14px] text-sm leading-normal text-ink">{{ $selected->body }}</p>

                <form id="reply-form" method="POST" action="{{ route('admin.reviews.update', $selected) }}" class="flex flex-col gap-2">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="reply">
                    <input type="hidden" name="review_id" value="{{ $selected->id }}">
                    <label for="reply" class="text-caption uppercase text-ink-secondary">Balasan Anda</label>
                    <textarea id="reply" name="reply" rows="3" maxlength="500" placeholder="Tulis balasan, maksimal 500 karakter" class="w-full rounded-[14px] border-espresso bg-page p-[14px] text-sm leading-normal text-ink placeholder:text-ink-secondary focus:border-espresso focus:ring-espresso">{{ old('reply', $selected->reply) }}</textarea>
                    @if ($errors->any())
                        <p class="text-caption text-danger" role="alert">{{ $errors->first() }}</p>
                    @endif
                    <p class="text-caption text-ink-secondary">Balasan tampil di bawah ulasan pada halaman pelanggan.</p>
                </form>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($selected->status !== 'approved')
                        <form method="POST" action="{{ route('admin.reviews.update', $selected) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="action" value="approve">
                            <button class="{{ $outlineButton }}">{{ $selected->status === 'hidden' ? 'Tampilkan lagi' : 'Setujui' }}</button>
                        </form>
                    @endif
                    @if ($selected->status !== 'hidden')
                        <form method="POST" action="{{ route('admin.reviews.update', $selected) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="action" value="hide">
                            <button class="{{ $outlineButton }}">Sembunyikan ulasan</button>
                        </form>
                    @endif
                    <button type="submit" form="reply-form" class="{{ $primaryButton }} ml-auto">{{ $selected->reply ? 'Simpan balasan' : 'Kirim balasan' }}</button>
                </div>

                <form method="POST" action="{{ route('admin.reviews.destroy', $selected) }}" onsubmit="return confirm('Hapus ulasan ini? Tindakan ini tidak bisa dibatalkan.')" class="border-t border-line pt-3">
                    @csrf
                    @method('DELETE')
                    <button class="text-label font-medium text-danger underline underline-offset-2 hover:opacity-70">Hapus ulasan</button>
                </form>
            </section>
        @endif
    </div>

    <x-admin.toast />
</x-admin-layout>
