@php
    $navigation = $navigation();
    $activeGroup = $navigation[$group] ?? $navigation['dashboard'];
    $user = auth()->user();
    $railItem = 'group relative flex size-10 items-center justify-center rounded-xl transition active:scale-95';
    $railIcon = 'icon-mask transition duration-300 group-hover:scale-110';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? $page ?? $activeGroup['label'] }} · Admin {{ config('app.name', 'Omakase Insight') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Funnel+Display:wght@300;500&family=Instrument+Serif:ital@0;1&family=Inter:wght@300;400;500;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="admin-ui min-h-screen bg-surface font-sans text-ink antialiased"
        style="background-image: linear-gradient(rgba(184, 156, 134, 0.06) 1px, transparent 1px), linear-gradient(90deg, rgba(184, 156, 134, 0.06) 1px, transparent 1px); background-size: 64px 64px;"
        x-data="{ flyout: null }"
        @keydown.escape.window="flyout = null"
        @open-modal.window="flyout = null"
    >
        <nav
            class="glass fixed left-6 top-6 z-40 flex flex-col items-center gap-2 rounded-[28px] p-3"
            aria-label="Navigasi admin"
            x-data="{
                hovered: null,
                get marker() { return this.hovered ?? this.$refs[flyout ?? @js($group)]?.offsetTop ?? 0 },
            }"
            @click.outside="flyout = null"
            @mouseleave="hovered = null"
            @focusout="hovered = null"
        >
            <a href="{{ $linkTo('admin.dashboard') }}" class="flex size-10 items-center justify-center rounded-xl border border-line-strong text-ink transition hover:bg-sunken active:scale-95" aria-label="Omakase Insight admin">
                <x-brand-mark class="h-[22px] w-[23px]" />
            </a>
            <span class="h-px w-6 bg-line" aria-hidden="true"></span>

            {{-- Latar hover yang meluncur antar-ikon; saat diam ia bersembunyi di balik ikon aktif. --}}
            <span x-cloak class="pointer-events-none absolute left-3 top-0 size-10 rounded-xl bg-line/70 transition-transform duration-300 ease-soft" :style="{ transform: `translateY(${marker}px)` }" aria-hidden="true"></span>

            @foreach ($navigation as $key => $navGroup)
                @php($isActive = $key === $group)
                @if (empty($navGroup['items']))
                    <a
                        href="{{ $linkTo($navGroup['route']) }}"
                        title="{{ $navGroup['label'] }}"
                        aria-label="{{ $navGroup['label'] }}"
                        x-ref="{{ $key }}"
                        @mouseenter="hovered = $el.offsetTop"
                        @focus="hovered = $el.offsetTop"
                        @class([$railItem, 'bg-espresso text-ink-inverse' => $isActive, 'text-ink' => ! $isActive])
                    >
                        <span class="{{ $railIcon }}" style="{{ $iconStyle($navGroup['icon']) }}" aria-hidden="true"></span>
                    </a>
                @else
                    <button
                        type="button"
                        title="{{ $navGroup['label'] }}"
                        aria-label="{{ $navGroup['label'] }}"
                        :aria-expanded="(flyout === '{{ $key }}').toString()"
                        @click="flyout = flyout === '{{ $key }}' ? null : '{{ $key }}'"
                        x-ref="{{ $key }}"
                        @mouseenter="hovered = $el.offsetTop"
                        @focus="hovered = $el.offsetTop"
                        @class([$railItem, 'bg-espresso text-ink-inverse' => $isActive, 'text-ink' => ! $isActive])
                    >
                        <span class="{{ $railIcon }}" style="{{ $iconStyle($navGroup['icon']) }}" aria-hidden="true"></span>
                    </button>

                    <div
                        x-show="flyout === '{{ $key }}'"
                        :class="flyout === '{{ $key }}' ? 'z-10' : flyout && 'delay-200'"
                        x-cloak
                        x-transition:enter="transition duration-300 ease-soft"
                        x-transition:enter-start="-translate-x-2 scale-[0.98] opacity-0"
                        x-transition:leave="transition duration-150 ease-out"
                        x-transition:leave-end="-translate-x-1 opacity-0"
                        class="absolute left-[calc(100%+14px)] top-0 flex w-72 origin-top-left flex-col gap-3 rounded-[20px] border border-line bg-surface p-4 shadow-glass-lg"
                    >
                        <p class="font-display text-title font-medium text-ink">{{ $navGroup['label'] }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($navGroup['items'] as $item)
                                @php($isCurrent = $isActive && $item['label'] === $page)
                                @if ($item['disabled'] ?? false)
                                    <div class="flex h-[84px] flex-col gap-2 rounded-[14px] bg-sunken p-3 text-ink opacity-60" aria-disabled="true">
                                        <span class="icon-mask" style="{{ $iconStyle($item['icon']) }}" aria-hidden="true"></span>
                                        <span class="text-label font-medium">{{ $item['label'] }}</span>
                                        <span class="text-caption text-ink-secondary">Segera hadir</span>
                                    </div>
                                @else
                                    <a
                                        href="{{ $linkTo($item['route']) }}"
                                        @class([
                                            'group flex h-[84px] flex-col gap-2 rounded-[14px] p-3 transition active:scale-[0.98]',
                                            'bg-espresso text-ink-inverse' => $isCurrent,
                                            'bg-sunken text-ink hover:bg-line' => ! $isCurrent,
                                        ])
                                        @if ($isCurrent) aria-current="page" @endif
                                        @if ($item['route'] === 'admin.check-in.index') data-check-in @endif
                                    >
                                        <span class="{{ $railIcon }}" style="{{ $iconStyle($item['icon']) }}" aria-hidden="true"></span>
                                        <span class="text-label font-medium">{{ $item['label'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="pb-6 pl-[104px] pr-6 pt-6">
            {{-- Top bar: Search Pill, Breadcrumb Pill, Profile Pill --}}
            <div class="flex flex-wrap items-start gap-4">
                <form method="GET" action="{{ $linkTo('admin.guests.index') }}" role="search" class="glass flex h-11 w-full max-w-[340px] items-center gap-2.5 rounded-[22px] px-4">
                    <img src="{{ asset('images/icons/search.svg') }}" alt="" width="20" height="20" class="size-5">
                    <label for="admin-search" class="sr-only">Cari tamu atau kode pass</label>
                    <input id="admin-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari tamu atau kode pass" class="w-full border-0 bg-transparent p-0 text-sm text-ink placeholder:text-ink-secondary focus:ring-0">
                </form>

                <div class="flex items-center gap-2 rounded-[22px] border border-line bg-surface/[.92] px-[18px] py-[13px] shadow-glass-lg backdrop-blur-[8px]">
                    <span class="text-sm text-ink-secondary">{{ $activeGroup['label'] }}</span>
                    @if ($page)
                        <span class="text-sm text-ink-secondary" aria-hidden="true">/</span>
                        <span class="text-label font-medium text-ink">{{ $page }}</span>
                    @endif
                </div>

                {{-- Slot opsional di kiri Profile Pill, mis. pill Pengingat di dashboard. --}}
                @isset($actions)
                    <div class="ml-auto flex items-start gap-3">{{ $actions }}</div>
                @endisset

                @if ($user)
                    <div @class(['relative', 'ml-auto' => ! isset($actions)]) x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open" :aria-expanded="open.toString()" class="glass flex items-center gap-2.5 rounded-[26px] py-1.5 pl-1.5 pr-4 text-left hover:bg-surface">
                            <span class="flex size-8 items-center justify-center rounded-2xl bg-inverse text-caption text-ink-inverse">{{ $initials($user->name) }}</span>
                            <span class="flex flex-col text-caption">
                                <span class="text-label font-medium text-ink">{{ $user->name }}</span>
                                <span class="text-ink-secondary">{{ $user->isAdmin() ? 'Owner' : 'Member' }}</span>
                            </span>
                        </button>

                        <div x-show="open" x-cloak x-transition:enter="transition duration-300 ease-soft" x-transition:enter-start="-translate-y-1 opacity-0" x-transition:leave="transition duration-150 ease-out" x-transition:leave-end="-translate-y-1 opacity-0" class="absolute right-0 z-30 mt-2 w-48 rounded-2xl border border-line bg-surface p-2 shadow-glass-lg">
                            <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2 text-sm text-ink hover:bg-sunken">Profil</a>
                            @if ($user->isAdmin())
                                <a href="{{ route('admin.pin.edit') }}" class="block rounded-xl px-3 py-2 text-sm text-ink hover:bg-sunken">Ganti PIN</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-xl px-3 py-2 text-left text-sm text-ink hover:bg-sunken">Keluar</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>

            <main class="mt-2">
                {{ $slot }}
            </main>
        </div>

        @unless (request()->routeIs('admin.check-in.*'))
            <x-admin.check-in-dialog />
        @endunless
    </body>
</html>
