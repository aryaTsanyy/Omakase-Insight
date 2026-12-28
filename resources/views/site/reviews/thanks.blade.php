
<x-site-layout title="Ulasan terkirim" :wizard="true">
    <div class="flex min-h-[calc(100vh-72px)] items-center justify-center px-4 py-12">
        <section class="w-full max-w-[560px] rounded-[40px] border border-line bg-sunken p-6 text-center sm:p-12">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-espresso text-ink-inverse" aria-hidden="true">
                <svg class="size-6" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            <h1 class="mt-6 font-serif text-[44px] leading-[1.05] tracking-[-0.01em] text-ink sm:text-[56px]">Terima kasih <em class="block">ulasanmu sudah masuk.</em></h1>
            <p class="mt-5 text-base text-ink-secondary">Tim kami membaca setiap ulasan. Ulasanmu tampil di website setelah disetujui owner.</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <x-site.button :href="route('site.reviews.index')" variant="primary">Lihat ulasan tamu</x-site.button>
                <a href="{{ route('site.home') }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-surface">Kembali ke beranda</a>
            </div>
        </section>
    </div>
</x-site-layout>
