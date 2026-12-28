{{--
    Kartu PIN admin di tengah layar (Figma: "Admin / 00 Login · PIN" 146:4158 dan "00c–00g Lupa PIN"), di atas denah
    ruangan yang samar. Isi kartu lewat slot.
--}}
@props(['title', 'heading', 'text' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ config('app.name', 'Omakase Insight') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Funnel+Display:wght@300;500&family=Inter:wght@300;400;500;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="relative min-h-screen overflow-x-hidden bg-surface font-sans text-ink antialiased">
        <img src="{{ asset('images/reservations/room-map.svg') }}" alt="" class="pointer-events-none fixed left-1/2 top-1/2 w-[1000px] max-w-none -translate-x-1/2 -translate-y-1/2 opacity-[.12]">
        <main class="relative flex min-h-screen items-center justify-center px-4 py-10">
            <div class="flex w-full max-w-[420px] flex-col items-center rounded-[28px] border border-line bg-surface/95 px-6 py-8 text-center shadow-glass-lg sm:px-8">
                <span class="flex size-[52px] items-center justify-center rounded-xl border border-line-strong text-ink" aria-hidden="true">
                    <x-brand-mark class="h-[22px] w-[23px]" />
                </span>
                <h1 class="mt-5 font-display text-title font-medium text-ink">{{ $heading }}</h1>
                @if ($text)
                    <p class="mt-1 max-w-[320px] text-sm text-ink-secondary">{{ $text }}</p>
                @endif
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
