@php
    $tabs = [
        'all' => 'Semua',
        'pending' => 'Menunggu',
        'approved' => 'Tampil',
        'hidden' => 'Disembunyikan',
    ];
    $statusLabel = [
        'pending' => ['Menunggu', 'bg-amber-100 text-amber-800'],
        'approved' => ['Tampil', 'bg-emerald-100 text-emerald-800'],
        'hidden' => ['Disembunyikan', 'bg-stone-200 text-stone-700'],
    ];
@endphp

<x-admin-layout group="data" page="Ulasan">
    <div class="mx-auto max-w-4xl px-4 py-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h1 class="text-2xl font-semibold text-ink">Ulasan</h1>
            <div class="text-right">
                <p class="text-3xl font-semibold text-ink">
                    {{ $average ? number_format($average, 1, ',', '.') : '-' }}
                    <span class="text-amber-500">★</span>
                </p>
                <p class="text-sm text-ink-secondary">Rata-rata ulasan yang tampil</p>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.reviews.index') }}" class="mt-6 flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label for="rating" class="text-sm text-ink-secondary">Filter rating</label>
            <select id="rating" name="rating" onchange="this.form.submit()" class="rounded-md border-line text-sm">
                <option value="">Semua bintang</option>
                @for ($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected($rating === $i)>{{ $i }} bintang
                    </option>
                @endfor
            </select>
            <noscript>
                <button class="rounded-md bg-espresso px-3 py-1.5 text-sm text-white">Terapkan</button>
            </noscript>
        </form>

        {{-- Tab --}}
        <nav class="mt-6 flex flex-wrap gap-2 border-b border-line pb-3">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.reviews.index', ['tab' => $key, 'rating' => $rating]) }}"
                    class="rounded-full px-4 py-1.5 text-sm {{ $tab === $key ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                    {{ $label }} ({{ $counts[$key] }})
                </a>
            @endforeach
        </nav>

        {{-- Daftar --}}
        <div class="mt-6 space-y-4">
            @forelse ($reviews as $review)
                <article class="rounded-lg border border-line bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-medium text-ink">{{ $review->user?->name ?? 'Member dihapus' }}</p>
                            <p class="text-sm text-ink-secondary">
                                {{ $review->service_label }}@if ($review->visit_date)
                                    , {{ $review->visit_date->locale('id')->translatedFormat('d F Y') }}
                                @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-amber-500" aria-label="Rating {{ $review->rating }} dari 5">
                                {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                            </p>
                            <span
                                class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs {{ $statusLabel[$review->status][1] }}">
                                {{ $statusLabel[$review->status][0] }}
                            </span>
                        </div>
                    </div>

                    <p class="mt-3 whitespace-pre-line break-words text-stone-800">{{ $review->body }}</p>

                    @if ($review->reply)
                        <div class="mt-4 rounded-md bg-stone-50 p-3 text-sm">
                            <p class="font-medium text-stone-700">Balasan Omakase Insight</p>
                            <p class="mt-1 whitespace-pre-line break-words text-stone-700">{{ $review->reply }}</p>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @if ($review->status !== 'approved')
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="action" value="approve">
                                <button
                                    class="rounded-md bg-emerald-600 px-4 py-2 sm:px-3 sm:py-1.5 text-sm text-white hover:bg-emerald-700">
                                    Setujui
                                </button>
                            </form>
                        @endif

                        @if ($review->status !== 'hidden')
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="action" value="hide">
                                <button
                                    class="rounded-md bg-stone-200 px-4 py-2 sm:px-3 sm:py-1.5 text-sm text-stone-800 hover:bg-stone-300">
                                    Sembunyikan
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}"
                            onsubmit="return confirm('Hapus ulasan ini? Tindakan ini tidak bisa dibatalkan.')">
                            @csrf
                            @method('DELETE')
                            <button
                                class="rounded-md bg-red-50 px-4 py-2 sm:px-3 sm:py-1.5 text-sm text-red-700 hover:bg-red-100">
                                Hapus
                            </button>
                        </form>
                    </div>

                    {{-- Balasan --}}
                    <details class="mt-4" @if ($errors->has('reply') && old('review_id') == $review->id) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-stone-700">
                            {{ $review->reply ? 'Ubah balasan' : 'Tulis balasan' }}
                        </summary>
                        <form method="POST" action="{{ route('admin.reviews.update', $review) }}" class="mt-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="action" value="reply">
                            <input type="hidden" name="review_id" value="{{ $review->id }}">
                            <textarea name="reply" rows="3" maxlength="500" class="w-full rounded-md border-stone-300 text-sm"
                                placeholder="Tulis balasan, maksimal 500 karakter">{{ old('review_id') == $review->id ? old('reply') : $review->reply }}</textarea>
                            @if (old('review_id') == $review->id)
                                @error('reply')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                            <button
                                class="mt-2 rounded-md bg-espresso px-4 py-2 sm:px-3 sm:py-1.5 text-sm text-white hover:bg-stone-700">
                                Simpan balasan
                            </button>
                        </form>
                    </details>
                </article>
                @empty
                    <div class="rounded-lg border border-dashed border-stone-300 p-10 text-center">
                        <p class="font-medium text-stone-800">Belum ada ulasan di tab ini.</p>
                        <p class="mt-1 text-sm text-ink-secondary">Ulasan baru dari member akan muncul di sini dan menunggu
                            persetujuanmu.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-6">{{ $reviews->links() }}</div>
        </div>
    </x-admin-layout>
