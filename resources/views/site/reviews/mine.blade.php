{{-- Ulasan saya (halaman member, Seyla): kunjungan hadir yang belum diulas, lalu ulasan yang sudah dikirim beserta statusnya. --}}
@php
    $statusLabel = [
        'pending' => ['Menunggu persetujuan', 'bg-warning'],
        'approved' => ['Tampil di website', 'bg-success'],
        'hidden' => ['Disembunyikan', 'bg-ink-disabled'],
    ];
@endphp

<x-site-layout title="Ulasan saya" :wizard="true">
    <section class="mx-auto max-w-[960px] px-4 py-12">
        <p class="text-overline font-bold uppercase text-ink-secondary">Member pass</p>
        <h1 class="mt-2 font-serif text-[44px] leading-[1.05] tracking-[-0.01em] text-ink sm:text-[56px]">Ulasan saya</h1>
        <p class="mt-3 max-w-[560px] text-base text-ink-secondary">
            Ceritakan pengalamanmu setelah berkunjung. Ulasan tampil di website setelah disetujui owner.
        </p>

        {{-- Kunjungan yang sudah hadir dan belum diulas --}}
        <h2 class="mt-10 font-display text-title font-medium text-ink">Kunjungan yang belum diulas</h2>
        <div class="mt-4 rounded-[32px] border border-line bg-sunken px-6 py-2">
            @forelse ($pendingVisits as $visit)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-4 last:border-b-0">
                    <div>
                        <p class="text-base text-ink">{{ $visit->service_type === 'omakase' ? 'Omakase session' : 'Daily café' }}</p>
                        <p class="text-sm text-ink-secondary">{{ $visit->date->locale('id')->translatedFormat('D, j M Y') }}</p>
                    </div>
                    <x-site.button :href="route('site.reviews.create', $visit)" variant="primary">Tulis ulasan</x-site.button>
                </div>
            @empty
                <div class="py-8 text-center">
                    <p class="text-base text-ink">Belum ada kunjungan yang menunggu ulasan.</p>
                    <p class="mt-1 text-sm text-ink-secondary">Tombol Tulis ulasan muncul setelah kamu hadir dan admin melakukan check-in.</p>
                </div>
            @endforelse
        </div>

        {{-- Ulasan yang sudah dikirim --}}
        <h2 class="mt-10 font-display text-title font-medium text-ink">Ulasan yang sudah dikirim</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @forelse ($myReviews as $review)
                <article class="self-start rounded-[32px] border border-line bg-sunken p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        @include('site.reviews._stars', ['rating' => $review->rating])
                        <span class="flex items-center gap-2 rounded-full border border-line px-3 py-1 text-label font-medium text-ink">
                            <span class="size-2 rounded-full {{ $statusLabel[$review->status][1] }}" aria-hidden="true"></span>{{ $statusLabel[$review->status][0] }}
                        </span>
                    </div>
                    <p class="mt-4 whitespace-pre-line break-words text-base leading-normal text-ink">{{ $review->body }}</p>

                    @if ($review->reply)
                        <div class="mt-4 rounded-3xl bg-page p-4">
                            <p class="text-overline font-bold uppercase text-ink-secondary">Balasan Omakase Insight</p>
                            <p class="mt-2 whitespace-pre-line break-words text-sm leading-normal text-ink">{{ $review->reply }}</p>
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-[32px] border border-line bg-sunken p-8 text-center text-base text-ink-secondary md:col-span-2">Kamu belum mengirim ulasan.</p>
            @endforelse
        </div>

        <a href="{{ route('site.member.pass') }}" class="mt-8 inline-block rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali ke Member Pass</a>
    </section>
</x-site-layout>
