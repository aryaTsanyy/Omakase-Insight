@php($bookUrl = $linkTo('site.reservations.create', url('/').'#omakase'))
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

        {{-- Pindah halaman memudar 250 ms --}}
        <style>
            @media (prefers-reduced-motion: no-preference) {
                @view-transition { navigation: auto; }
                ::view-transition-old(root), ::view-transition-new(root) { animation-duration: 250ms; animation-timing-function: ease-out; }
            }
        </style>
    </head>
    <body class="bg-page font-sans text-ink antialiased">
        <div class="flex min-h-screen flex-col">
            <x-site.navbar :theme="$navbar" />

            <main class="flex-1">
                {{ $slot }}
            </main>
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
