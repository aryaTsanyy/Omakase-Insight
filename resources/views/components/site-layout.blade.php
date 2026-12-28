@php
    $user = auth()->user();
    $isMember = $user && ! $user->isAdmin();
    $isAdmin = $user && $user->isAdmin();
    $bookUrl = $linkTo('site.reservations.create', url('/').'#omakase');
    $memberPassUrl = route('site.member.pass');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'Omakase Insight') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Funnel+Display:wght@300;500&family=Instrument+Serif:ital@0;1&family=Inter:wght@300;400;500;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{--
            Pindah halaman di situs publik (ganti bulan, langkah wizard berikutnya) memudar 250 ms seperti Dissolve di
            prototipe Figma, tanpa layar kosong di antaranya. Browser yang belum mendukung View Transitions berpindah biasa.
        --}}
        <style>
            @media (prefers-reduced-motion: no-preference) {
                @view-transition { navigation: auto; }
                ::view-transition-old(root), ::view-transition-new(root) { animation-duration: 250ms; animation-timing-function: ease-out; }
            }
        </style>
    </head>
    <body class="bg-page font-sans text-ink antialiased">
        <div class="flex min-h-screen flex-col">
            @if ($wizard)
            {{-- Navbar wizard (Figma: Navbar / Type=Non-member dan Type=Member) --}}
            <header class="sticky top-0 z-40 border-b border-line bg-page [view-transition-name:site-header]" x-data="{ open: false }">
                <nav class="flex h-[72px] items-center justify-between gap-4 px-4 lg:px-12">
                    <a href="{{ url('/') }}" class="whitespace-nowrap font-display text-title font-medium text-ink">Omakase Insight</a>

                    <div class="hidden items-center gap-8 text-sm text-ink lg:flex">
                        @foreach ($wizardLinks() as $link)
                            <a href="{{ $link['href'] }}" class="transition hover:opacity-70">{{ $link['label'] }}</a>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-3">
                        @if ($isAdmin)
                            <a href="{{ route('admin.dashboard') }}" class="hidden whitespace-nowrap rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken sm:block">Dashboard admin</a>
                        @elseif ($isMember)
                            <span class="hidden size-10 items-center justify-center rounded-full bg-sunken text-sm font-medium text-ink sm:flex" aria-hidden="true">{{ \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
                            <a href="{{ $memberPassUrl }}" class="hidden whitespace-nowrap rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken sm:block">Member Pass</a>
                            <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                                @csrf
                                <button type="submit" class="whitespace-nowrap px-2 py-3 text-sm text-ink-secondary transition hover:text-ink">Keluar</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="hidden whitespace-nowrap rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken sm:block">Masuk Member</a>
                        @endif
                        <a href="{{ $bookUrl }}" class="whitespace-nowrap rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Reservasi</a>
                    </div>
                </nav>
            </header>
            @else
            {{-- Navbar (Figma: Navbar / Type=Website, Navbar Mobile) --}}
            <header class="sticky top-0 z-40 px-4 pt-4 lg:px-6" x-data="{ open: false }">
                {{-- Desktop --}}
                <nav class="mx-auto hidden h-14 max-w-[1392px] items-center justify-between rounded-full border border-line bg-surface px-8 py-2 drop-shadow-navbar backdrop-blur-[12px] lg:flex">
                    <a href="{{ url('/') }}" class="flex items-center gap-3" aria-label="Omakase Insight, beranda">
                        <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" width="34" height="34" class="size-[34px]">
                        <img src="{{ asset('images/brand/logo-wordmark.svg') }}" alt="Omakase Insight" width="74" height="31.4844" class="h-[31.484px] w-[74px]">
                    </a>

                    <div class="flex items-center gap-8 text-sm text-ink">
                        @foreach ($menuLinks() as $link)
                            <a href="{{ $link['href'] }}" class="transition hover:opacity-70">{{ $link['label'] }}</a>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-3">
                        @isset($seats)
                            <div class="flex items-center gap-2 rounded-full border border-line px-4 py-2">
                                <img src="{{ asset('images/icons/live-dot.svg') }}" alt="" width="8" height="8" class="size-2">
                                <span class="whitespace-nowrap text-sm text-ink-secondary">{{ $seats }}</span>
                            </div>
                        @endisset

                        @if ($isAdmin)
                            <a href="{{ route('admin.dashboard') }}" class="whitespace-nowrap rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken">Dashboard admin</a>
                        @elseif ($isMember)
                            <a href="{{ $memberPassUrl }}" class="whitespace-nowrap rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken">Member Pass</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="whitespace-nowrap px-2 py-3 text-sm text-ink-secondary transition hover:text-ink">Keluar</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="whitespace-nowrap rounded-full border border-espresso px-6 py-3 text-sm text-ink transition hover:bg-sunken">Masuk Member</a>
                        @endif

                        <a href="{{ $bookUrl }}" class="whitespace-nowrap rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Book omakase</a>
                    </div>
                </nav>

                {{-- Mobile --}}
                <nav class="-mx-4 -mt-4 flex items-center justify-between bg-page/90 px-4 pb-3 pt-4 backdrop-blur-[12px] lg:hidden">
                    <a href="{{ url('/') }}" class="whitespace-nowrap font-display text-title font-medium text-ink">Omakase Insight</a>

                    @if ($isMember)
                        <div class="flex items-center gap-2">
                            <a href="{{ $memberPassUrl }}" class="whitespace-nowrap rounded-full border border-line px-4 py-2 text-sm text-ink">Member Pass</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="whitespace-nowrap px-2 py-2 text-sm text-ink-secondary transition hover:text-ink">Keluar</button>
                            </form>
                        </div>
                    @else
                        <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="mobile-menu" class="whitespace-nowrap rounded-full border border-line px-4 py-2 text-sm text-ink">
                            <span x-text="open ? 'Tutup' : 'Menu'">Menu</span>
                        </button>
                    @endif
                </nav>

                @unless ($isMember)
                <div id="mobile-menu" x-show="open" x-cloak x-transition @click.outside="open = false" class="absolute inset-x-4 top-full mt-2 rounded-3xl border border-line bg-surface p-4 shadow-glass-lg lg:hidden">
                    <div class="flex flex-col">
                        @foreach ($menuLinks() as $link)
                            <a href="{{ $link['href'] }}" @click="open = false" class="rounded-xl px-3 py-3 text-sm text-ink hover:bg-sunken">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                    <div class="mt-3 flex flex-col gap-2 border-t border-line pt-4">
                        @if ($isAdmin)
                            <a href="{{ route('admin.dashboard') }}" class="rounded-full border border-espresso px-6 py-3 text-center text-sm text-ink">Dashboard admin</a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full border border-espresso px-6 py-3 text-center text-sm text-ink">Masuk Member</a>
                        @endif
                        <a href="{{ $bookUrl }}" class="rounded-full bg-espresso px-6 py-3 text-center text-sm text-ink-inverse">Book omakase</a>
                    </div>
                </div>
                @endunless
            </header>
            @endif

            <main class="flex-1">
                {{ $slot }}
            </main>
            {{-- Footer (Figma: Section/Footer). Halaman wizard tidak memakai footer. --}}
            @unless ($wizard)
            <footer id="footer" class="bg-roast px-6 pb-12 pt-16 lg:px-28 lg:pt-24">
                <div class="mx-auto grid max-w-[1216px] gap-12 sm:grid-cols-2 lg:grid-cols-4 lg:gap-16">
                    <div class="flex flex-col gap-6">
                        <img src="{{ asset('images/brand/logo-badge.svg') }}" alt="Omakase Insight" width="120" height="120" class="size-[120px]">
                        <p class="max-w-[260px] text-base text-roast-muted">A small coffee room for eight. Coffee &amp; share insight.</p>
                    </div>

                    <div class="flex flex-col gap-3 text-sm text-roast-text">
                        <p class="text-overline font-bold uppercase text-roast-muted">Visit</p>
                        <p>Lavali Cluster, Blok A7, Karangwangkal, Purwokerto Utara</p>
                        <p>Café · Mon–Fri 08:00–19:00</p>
                        <p>Café · Sat–Sun 17:00–20:00</p>
                        <p>Omakase · Sat–Sun 10:00–16:15</p>
                    </div>

                    <div class="flex flex-col gap-3 text-sm text-roast-text">
                        <p class="text-overline font-bold uppercase text-roast-muted">Book</p>
                        <a href="{{ $bookUrl }}" class="hover:underline">Omakase session</a>
                        <a href="{{ $linkTo('site.reservations.cafe', url('/').'#cafe') }}" class="hover:underline">Reserve a café seat</a>
                        <a href="{{ url('/').'#cafe' }}" class="hover:underline">Daily café (1–4 hours)</a>
                        <a href="{{ $linkTo('site.reservations.check') }}" class="hover:underline">Cek reservasi</a>
                    </div>

                    <div class="flex flex-col gap-3 text-sm text-roast-text">
                        <p class="text-overline font-bold uppercase text-roast-muted">Elsewhere</p>
                        <p>Instagram @omakaseinsight</p>
                        <p>WhatsApp</p>
                        <p>Email</p>
                    </div>
                </div>
            </footer>
            @endunless
        </div>
    </body>
</html>
