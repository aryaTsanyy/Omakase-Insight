@php
    $statusLabel = [
        'pending' => ['Menunggu persetujuan', 'bg-amber-100 text-amber-800'],
        'approved' => ['Tampil di website', 'bg-emerald-100 text-emerald-800'],
        'hidden' => ['Disembunyikan', 'bg-stone-200 text-stone-700'],
    ];
@endphp

<x-site-layout>
    <section class="mx-auto max-w-3xl px-4 py-8 sm:py-12">
        <h1 class="text-2xl font-semibold text-ink sm:text-3xl">Ulasan saya</h1>
        <p class="mt-2 text-ink-secondary">
            Ceritakan pengalamanmu setelah berkunjung. Ulasan tampil di website setelah disetujui owner.
        </p>

        {{-- Kunjungan yang sudah hadir dan belum diulas --}}
        <h2 class="mt-10 text-lg font-semibold text-ink">Kunjungan yang belum diulas</h2>
        <div class="mt-4 space-y-3">
            @forelse ($pendingVisits as $visit)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-white p-4">
                    <div>
                        <p class="font-medium text-ink">
                            {{ $visit->service_type === 'omakase' ? 'Omakase session' : 'Daily café' }}
                        </p>
                        <p class="text-sm text-ink-secondary">
                            {{ \Carbon\Carbon::parse($visit->date)->locale('id')->translatedFormat('d F Y') }}
                        </p>
                    </div>
                    <a href="{{ route('site.reviews.create', $visit) }}"
                       class="rounded-md bg-espresso px-4 py-2 text-sm text-white hover:opacity-90">
                        Tulis ulasan
                    </a>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-line p-8 text-center">
                    <p class="font-medium text-ink">Belum ada kunjungan yang menunggu ulasan.</p>
                    <p class="mt-1 text-sm text-ink-secondary">
                        Tombol Tulis ulasan muncul setelah kamu hadir dan admin melakukan check-in.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Ulasan yang sudah dikirim --}}
        <h2 class="mt-10 text-lg font-semibold text-ink">Ulasan yang sudah dikirim</h2>
        <div class="mt-4 space-y-3">
            @forelse ($myReviews as $review)
                <article class="rounded-lg border border-line bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <p class="text-amber-500" aria-label="Rating {{ $review->rating }} dari 5">
                            {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                        </p>
                        <span class="rounded-full px-2.5 py-0.5 text-xs {{ $statusLabel[$review->status][1] }}">
                            {{ $statusLabel[$review->status][0] }}
                        </span>
                    </div>
                    <p class="mt-3 whitespace-pre-line break-words text-ink">{{ $review->body }}</p>

                    @if ($review->reply)
                        <div class="mt-3 rounded-md bg-stone-50 p-3 text-sm">
                            <p class="font-medium text-ink">Balasan Omakase Insight</p>
                            <p class="mt-1 whitespace-pre-line break-words text-ink-secondary">{{ $review->reply }}</p>
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-lg border border-dashed border-line p-8 text-center">
                    <p class="font-medium text-ink">Kamu belum mengirim ulasan.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-site-layout>
