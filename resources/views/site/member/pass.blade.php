{{--
    Member Pass (Figma: Front 45:671, Back 45:857, Cancel Dialog 50:840, kosong 232:2054).
    Variabel: $member, $upcoming (reservasi mendatang), $visits (2 kunjungan terakhir), $visitCount.
    Kartu dibalik dengan klik. Undangan event belum ada fiturnya, jadi diganti tautan Ulasan saya.
--}}
@use('App\Models\Reservation')
@php
    $tier = trim($member->tier ?: 'Insight').(str_contains(strtolower((string) $member->tier), 'tier') ? '' : ' Tier');
    $isEmpty = $upcoming->isEmpty() && $visitCount === 0;
    $topic = fn (Reservation $reservation): string => $reservation->omakaseSession?->shared_topic ?? Reservation::SERVICE_LABELS[$reservation->service_type];
    $face = 'col-start-1 row-start-1 w-full self-start rounded-[24px] border border-line bg-surface p-6 text-left shadow-[0_24px_48px_rgba(43,36,31,0.18)] [backface-visibility:hidden]';
    // Pola garis hiasan seperti barcode di Figma (lebar, tinggi dalam persen); check-in memakai kode reservasi.
    $bars = [[2, 100], [4, 75], [2, 100], [8, 100], [2, 66], [4, 100], [2, 100], [2, 50], [6, 100], [2, 100], [4, 75], [2, 100], [8, 100], [2, 66], [4, 100], [2, 100], [2, 50], [6, 100], [3, 75], [2, 100], [2, 100], [8, 66], [2, 100], [4, 100], [2, 50], [6, 100], [2, 100], [2, 75], [4, 100], [2, 100], [8, 66], [2, 100], [4, 100], [2, 50], [2, 100], [6, 100]];
@endphp

<x-site-layout title="Member Pass" :wizard="true">
    @if ($isEmpty)
        <div class="flex min-h-[calc(100vh-72px)] flex-col items-center justify-center px-4 py-12">
            <div class="w-full max-w-[560px] rounded-[40px] border border-line bg-sunken p-6 text-center sm:p-12">
                <p class="text-overline font-bold uppercase text-ink-secondary">Member pass · {{ $member->member_number ?? $member->name }}</p>
                <h1 class="mt-3 font-serif text-[40px] leading-[1.1] tracking-[-0.01em] text-ink sm:text-[56px]">Belum ada kunjungan <em class="block">pass kamu menunggu.</em></h1>
                <p class="mt-5 text-base text-ink-secondary">Riwayat dan reservasi mendatangmu akan tampil di sini setelah kamu memesan sesi pertama.</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <x-site.button :href="route('site.reservations.create')" variant="primary">Pesan sekarang</x-site.button>
                    <a href="{{ route('site.home') }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-surface">Kembali ke beranda</a>
                </div>
            </div>
        </div>
    @else
        <div class="flex min-h-[calc(100vh-72px)] flex-col items-center px-4 pb-8" x-data="{ back: @js($errors->any()), cancel: null }">
            <x-site.lanyard height="h-20 sm:h-[120px]" />
            <h1 class="sr-only">Member Pass {{ $member->name }}</h1>

            <div class="w-full max-w-[340px] [perspective:1400px]">
                <div class="grid transition-transform duration-700 ease-soft [transform-style:preserve-3d] motion-reduce:transition-none" :class="back && '[transform:rotateY(180deg)]'">
                    {{-- Depan --}}
                    <div class="{{ $face }} cursor-pointer" @click="back = true" :inert="back">
                        <x-site.logo />
                        <div class="mt-6 flex items-center justify-between">
                            <p class="text-overline font-bold uppercase text-ink-secondary">Omakase membership</p>
                            <span class="size-2 rounded-full bg-success" title="Akun aktif"></span>
                        </div>
                        <p class="mt-6 font-serif text-[26px] italic leading-tight text-ink">{{ $member->name }}</p>
                        <p class="mt-1 text-caption text-ink-secondary">{{ $tier }} · Since {{ $member->created_at->format('M Y') }}</p>
                        <div class="mt-6 flex h-24 items-start justify-between" aria-hidden="true">
                            @foreach ($bars as [$width, $height])
                                <span class="bg-espresso" style="width: {{ $width }}px; height: {{ $height }}%"></span>
                            @endforeach
                        </div>
                        <p class="mt-3 text-center text-caption text-ink-secondary">No. {{ $member->member_number ?? '-' }} · {{ $tier }}</p>
                        <button type="button" class="mt-6 block w-full text-center text-caption text-ink-secondary hover:text-ink">Ketuk kartu untuk membalik</button>
                    </div>

                    {{-- Belakang --}}
                    <div class="{{ $face }} cursor-pointer [transform:rotateY(180deg)]" @click="back = false" :inert="! back">
                        <div class="flex items-center justify-between">
                            <p class="text-overline font-bold uppercase text-ink-secondary">Omakase membership</p>
                            <span class="size-2 rounded-full bg-success" title="Akun aktif"></span>
                        </div>

                        @if ($errors->any())
                            <p class="mt-4 rounded-xl border border-danger px-3 py-2 text-caption text-danger" role="alert">{{ $errors->first() }}</p>
                        @endif

                        <section class="mt-5 rounded-xl bg-page p-4 text-caption text-ink">
                            <div class="flex justify-between text-overline font-bold uppercase text-ink-secondary">
                                <h2>Upcoming</h2>
                                <p>{{ $upcoming->count() }} {{ Str::plural('sitting', $upcoming->count()) }}</p>
                            </div>
                            @forelse ($upcoming as $reservation)
                                <div class="mt-3">
                                    <div class="flex justify-between gap-3">
                                        <a href="{{ route('site.reservations.show', $reservation) }}" @click.stop class="truncate hover:underline">{{ $topic($reservation) }}</a>
                                        <span class="shrink-0 text-ink-secondary">{{ $reservation->date->format('d.m.y') }}</span>
                                    </div>
                                    <div class="mt-1 flex justify-between gap-3">
                                        <span>{{ substr($reservation->start_time, 0, 5) }} · {{ $reservation->seatPlace() }}</span>
                                        @if ($reservation->canBeCancelledByGuest())
                                            <button
                                                type="button"
                                                @click.stop="cancel = @js(['action' => route('site.reservations.cancel', $reservation), 'title' => $topic($reservation), 'detail' => $reservation->date->format('d.m.y').' · '.substr($reservation->start_time, 0, 5).' · '.$reservation->seatPlace()])"
                                                class="shrink-0 underline underline-offset-2 hover:opacity-70"
                                            >Batalkan</button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="mt-3 text-ink-secondary">Belum ada reservasi mendatang.</p>
                                <a href="{{ route('site.reservations.create') }}" @click.stop class="mt-1 inline-block underline underline-offset-2 hover:opacity-70">Pesan sesi</a>
                            @endforelse
                        </section>

                        <section class="mt-4 rounded-xl bg-page p-4 text-caption text-ink">
                            <div class="flex justify-between text-overline font-bold uppercase text-ink-secondary">
                                <h2>Visit history</h2>
                                <p>{{ $visitCount }} {{ Str::plural('sitting', $visitCount) }}</p>
                            </div>
                            @foreach ($visits as $reservation)
                                <div class="mt-3 flex justify-between gap-3">
                                    <span class="truncate">{{ $topic($reservation) }}</span>
                                    <span class="shrink-0 text-ink-secondary">{{ $reservation->date->format('d.m.y') }}</span>
                                </div>
                            @endforeach
                            <a href="{{ route('site.member.history') }}" @click.stop class="mt-3 flex justify-between hover:opacity-70"><span class="underline underline-offset-2">Lihat semua riwayat</span><span aria-hidden="true">→</span></a>
                        </section>

                        <section class="mt-4 rounded-xl bg-page p-4 text-caption text-ink">
                            <h2 class="text-overline font-bold uppercase text-ink-secondary">Ulasan</h2>
                            <a href="{{ route('site.reviews.mine') }}" @click.stop class="mt-3 flex justify-between hover:opacity-70"><span class="underline underline-offset-2">Tulis dan lihat ulasan saya</span><span aria-hidden="true">→</span></a>
                        </section>

                        <button type="button" class="mt-5 block w-full text-center text-caption text-ink-secondary hover:text-ink">Ketuk kartu untuk membalik</button>
                    </div>
                </div>
            </div>

            <div class="mt-auto flex items-center gap-6 pt-10 text-caption text-ink-secondary">
                <a href="{{ route('site.reservations.check') }}" class="underline underline-offset-2 hover:text-ink">Cek Reservasi</a>
                <form method="POST" action="{{ route('logout') }}" class="sm:hidden">
                    @csrf
                    <button type="submit" class="underline underline-offset-2 hover:text-ink">Keluar</button>
                </form>
            </div>

            {{-- Dialog batalkan --}}
            <div x-show="cancel" x-cloak @keydown.escape.window="cancel = null" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cancel-title">
                <div class="fixed inset-0 bg-espresso/60" x-show="cancel" x-transition.opacity @click="cancel = null" aria-hidden="true"></div>
                <div x-show="cancel" x-transition x-effect="cancel && $nextTick(() => $refs.keep.focus())" class="relative w-full max-w-[400px] rounded-[24px] border border-line bg-surface p-8 shadow-glass-lg">
                    <p class="text-overline font-bold uppercase text-ink-secondary">Batalkan reservasi</p>
                    <h2 id="cancel-title" class="mt-5 font-display text-h3 font-medium text-ink">Batalkan sesi ini?</h2>
                    <div class="mt-5 rounded-2xl bg-sunken p-4">
                        <p class="text-base text-ink" x-text="cancel?.title"></p>
                        <p class="mt-1 text-sm text-ink-secondary" x-text="cancel?.detail"></p>
                    </div>
                    <p class="mt-5 text-sm leading-normal text-ink-secondary">Kursi akan dilepas untuk tamu lain dan tidak bisa dikembalikan. DP yang sudah dibayar dikembalikan manual oleh owner lewat WhatsApp.</p>
                    <form method="POST" :action="cancel?.action" class="mt-5 flex flex-col gap-3">
                        @csrf
                        <input type="hidden" name="confirm" value="1">
                        <button type="submit" class="w-full rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Ya, batalkan</button>
                        <button type="button" x-ref="keep" @click="cancel = null" class="w-full rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-site-layout>
