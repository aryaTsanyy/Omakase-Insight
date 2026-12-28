{{-- Navbar semua halaman customer --}}
@props(['theme' => 'light'])

@php
    $user = auth()->user();
    $isMember = $user && !$user->isAdmin();
    $home = url('/');
    $links = [
        'The Story' => $home . '#pause',
        'Café' => $home . '#cafe',
        'Omakase' => $home . '#omakase',
        'Visit' => $home . '#visit',
    ];
    [$accountLabel, $accountUrl] = match (true) {
        $user === null => ['Masuk Member', route('login')],
        $user->isAdmin() => ['Dashboard admin', route('admin.dashboard')],
        default => ['Member Pass', route('site.member.pass')],
    };
    $bookUrl = route('site.reservations.create');

    $isDark = $theme === 'dark';
    $button = 'whitespace-nowrap rounded-full border px-5 py-2.5 text-center text-sm transition';
    $outline =
        $button . ' ' . ($isDark ? 'border-white/35 hover:bg-white/10' : 'border-espresso/40 hover:bg-espresso/5');
    $solid =
        $button .
        ' border-transparent hover:opacity-90 ' .
        ($isDark ? 'bg-roast-text text-ink' : 'bg-espresso text-ink-inverse');
    $hover = $isDark ? 'hover:bg-white/10' : 'hover:bg-espresso/5';
@endphp

<header x-data="siteNavbar" @scroll.window.passive="onScroll()" @keydown.escape.window="open = false"
    @click.outside="open = false" @focusin="hidden = false" :class="hidden && '-translate-y-[calc(100%+24px)]'"
    class="pointer-events-none sticky top-0 z-40 h-[72px] px-3 pt-2 transition-transform duration-500 ease-soft sm:px-6"
    data-motion>
    <div data-theme="{{ $isDark ? 'dark' : 'light' }}" data-solid="false" :data-solid="(solid || open).toString()"
        class="nav-glass pointer-events-auto mx-auto max-w-[1392px] rounded-[29px] [view-transition-name:site-header] {{ $isDark ? 'text-roast-text' : 'text-ink' }}">
        <nav class="flex h-14 items-center justify-between gap-4 pl-5 pr-2 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:gap-6 lg:pl-7"
            aria-label="Navigasi utama">
            <a href="{{ $home }}" aria-label="Omakase Insight, beranda" class="justify-self-start">
                <x-site.logo :inverse="$isDark" />
            </a>

            <div class="hidden items-center gap-6 text-sm lg:flex xl:gap-8">
                @foreach ($links as $label => $href)
                    <a href="{{ $href }}" class="transition hover:opacity-70">{{ $label }}</a>
                @endforeach
            </div>

            <div class="hidden items-center gap-2 justify-self-end lg:flex">
                @if ($isMember)
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="whitespace-nowrap px-3 py-2.5 text-sm transition hover:opacity-70">Keluar</button>
                    </form>
                @endif
                <a href="{{ $accountUrl }}" class="{{ $outline }}">{{ $accountLabel }}</a>
                <a href="{{ $bookUrl }}" class="{{ $solid }}">Reservasi</a>
            </div>

            <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="false"
                aria-controls="mobile-menu" class="{{ $outline }} lg:hidden">
                <span x-text="open ? 'Tutup' : 'Menu'">Menu</span>
            </button>
        </nav>

        <div id="mobile-menu" inert :inert="!open"
            :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
            class="grid grid-rows-[0fr] opacity-0 transition-[grid-template-rows,opacity] duration-500 ease-soft lg:hidden">
            <div class="max-h-[calc(100vh-88px)] overflow-y-auto">
                <div class="flex flex-col px-3 pt-1">
                    @foreach ($links as $label => $href)
                        <a href="{{ $href }}" @click="open = false"
                            class="rounded-xl px-3 py-3 text-sm {{ $hover }}">{{ $label }}</a>
                    @endforeach
                </div>
                <div
                    class="mx-3 mt-2 flex flex-col gap-2 border-t pb-4 pt-4 {{ $isDark ? 'border-white/15' : 'border-espresso/10' }}">
                    <a href="{{ $accountUrl }}" class="{{ $outline }}">{{ $accountLabel }}</a>
                    <a href="{{ $bookUrl }}" class="{{ $solid }}">Reservasi</a>
                    @if ($isMember)
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="w-full rounded-full px-6 py-2.5 text-sm {{ $hover }}">Keluar</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</header>
