{{--
    Halaman akun di luar login: lupa / atur kata sandi, konfirmasi, verifikasi email (Figma: "Atur kata sandi" 232:2079).
    Judul lewat slot title dan italic, isi form lewat slot utama.
--}}
<x-site-layout :title="isset($title) ? trim(strip_tags($title.' '.($italic ?? ''))) : null" :wizard="true">
    <div class="flex min-h-[calc(100vh-72px)] items-center justify-center px-4 py-12">
        <div class="w-full max-w-[560px] rounded-[40px] border border-line bg-sunken p-6 sm:p-12">
            @isset($title)
                <p class="text-overline font-bold uppercase text-ink-secondary">Akun member</p>
                <h1 class="mb-3 mt-2 font-serif text-[44px] leading-[1.1] tracking-[-0.01em] text-ink sm:text-[56px]">
                    {{ $title }}
                    @isset($italic)
                        <em class="block">{{ $italic }}</em>
                    @endisset
                </h1>
            @endisset
            {{ $slot }}
        </div>
    </div>
</x-site-layout>
