<x-site-layout navbar="dark">
    <div data-home>
        @include('site.home._hero')
        @include('site.home._pause')
        @include('site.home._two-ways')

        <section id="cafe" class="scroll-mt-20 px-4 py-16 sm:px-6 lg:py-28" data-reveal="img, li">
            @include('site.menu._home')
        </section>

        {{-- Omakase: setlist musim ini (Jani) + jadwal sesi (Rafi) --}}
        <section id="omakase" class="bg-roast px-4 py-16 text-roast-text sm:px-6 lg:py-28">
            <div class="mx-auto flex max-w-[1216px] flex-col gap-16 lg:gap-20">
                @include('site.home._omakase-intro')
                <div data-reveal="li">
                    @includeIf('site.menu._omakase')
                </div>
                <div id="schedule" class="scroll-mt-20" data-reveal=":scope > .grid > div">
                    @include('site.schedule._home')
                </div>
            </div>
        </section>

        @include('site.home._work-here')
        @include('site.home._rules')

        <div data-reveal="article">
            @include('site.reviews._home')
        </div>

        @include('site.home._room')
        @include('site.home._find-us')
        @include('site.home._closing')
    </div>
</x-site-layout>
