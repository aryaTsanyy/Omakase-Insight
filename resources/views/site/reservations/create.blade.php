{{--
    Wizard 01 · Visit & Schedule, satu halaman untuk Omakase dan Daily café (Figma: kartu "Choose your visit"
    NAVIGATE_TO frame lain dengan transisi Dissolve 250 ms ease-out). Kedua panel dirender sekaligus; switchTo()
    menukar panel di tempat (crossfade), mengganti URL ke /reservations atau /reservations/cafe lewat history.pushState
    agar tautan tetap bisa dibagikan, dan tombol Back browser mengembalikan panel sebelumnya.
    Variabel dari VisitSchedule::page(): $type ('omakase'|'cafe'), $omakase, $cafe.
--}}
@php
    $appName = config('app.name', 'Omakase Insight');
    $titles = ['omakase' => 'Reservasi Omakase', 'cafe' => 'Reservasi Daily café'];
    $urls = [
        'omakase' => $type === 'omakase' ? request()->fullUrl() : route('site.reservations.create'),
        'cafe' => $type === 'cafe' ? request()->fullUrl() : route('site.reservations.cafe'),
    ];
@endphp

<x-site-layout :title="$titles[$type]" :wizard="true">
    <div
        class="mx-auto grid w-full max-w-[1440px] px-4 pb-32 pt-8 lg:px-12"
        x-data="{
            type: @js($type),
            urls: @js($urls),
            titles: @js(array_map(fn (string $title): string => $title.' · '.$appName, $titles)),
            switchTo(type) {
                if (type === this.type) return;
                this.type = type;
                history.pushState({ visitType: type }, '', this.urls[type]);
                document.title = this.titles[type];
            },
            remember(type, url) {
                this.urls[type] = url;
                if (this.type === type) history.replaceState({ visitType: type }, '', url);
            },
        }"
        x-init="history.replaceState({ visitType: type }, '', location.href)"
        @popstate.window="
            type = $event.state?.visitType ?? (location.pathname.replace(/\/$/, '').endsWith('/cafe') ? 'cafe' : 'omakase');
            document.title = titles[type];
        "
    >
        {{-- Kedua panel di sel grid yang sama, jadi saling menimpa selama crossfade tanpa melompat. --}}
        <div class="col-start-1 row-start-1" x-show="type === 'omakase'" @if ($type !== 'omakase') x-cloak @endif
            x-transition:enter="transition-opacity duration-[250ms] ease-out" x-transition:enter-start="opacity-0" x-transition:leave="transition-opacity duration-[250ms] ease-out" x-transition:leave-end="opacity-0"
        >
            @include('site.reservations._visit-omakase')
        </div>

        <div class="col-start-1 row-start-1" x-show="type === 'cafe'" @if ($type !== 'cafe') x-cloak @endif
            x-transition:enter="transition-opacity duration-[250ms] ease-out" x-transition:enter-start="opacity-0" x-transition:leave="transition-opacity duration-[250ms] ease-out" x-transition:leave-end="opacity-0"
        >
            @include('site.reservations._visit-cafe')
        </div>
    </div>
</x-site-layout>
