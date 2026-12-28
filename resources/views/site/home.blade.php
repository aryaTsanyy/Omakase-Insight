{{--
    Homepage (Arya). Urutan section mengikuti Figma page "Page" → "Homepage" (196:7592).
    Section fitur diisi partial pemiliknya: menu (Jani), jadwal (Rafi), ulasan (Seyla).
--}}
<x-site-layout>
    @include('site.home._hero')
    @include('site.home._pause')
    @include('site.home._two-ways')

    {{-- Everyday menu (Jani) --}}
    <section id="cafe" class="scroll-mt-20 px-4 py-16 sm:px-6 lg:py-28">
        @include('site.menu._home')
    </section>

    {{-- Omakase: setlist musim ini (Jani) + jadwal sesi (Rafi) --}}
    <section id="omakase" class="scroll-mt-20 bg-roast px-4 py-16 text-roast-text sm:px-6 lg:py-28">
        <div class="mx-auto flex max-w-[1216px] flex-col gap-16 lg:gap-20">
            @include('site.home._omakase-intro')
            @includeIf('site.menu._omakase')
            <div id="schedule" class="scroll-mt-28">
                @include('site.schedule._home')
            </div>
        </div>
    </section>

    @include('site.home._work-here')
    @include('site.home._cards')
    @include('site.home._rules')

    {{-- Ulasan (Seyla) --}}
    @include('site.reviews._home')

    @include('site.home._room')
    @include('site.home._find-us')
    @include('site.home._closing')
</x-site-layout>
