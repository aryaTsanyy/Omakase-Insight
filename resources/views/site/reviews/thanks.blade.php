<x-site-layout>
    <section class="mx-auto max-w-xl px-4 py-20 text-center">
        <h1 class="text-2xl font-semibold text-stone-900">Terima kasih atas ulasanmu</h1>
        <p class="mt-3 text-stone-600">
            Ulasanmu sudah kami terima dan akan tampil di website setelah disetujui owner.
        </p>
        <a href="{{ route('site.reviews.index') }}"
           class="mt-8 inline-block rounded-md bg-stone-900 px-5 py-2.5 text-white hover:bg-stone-700">
            Lihat ulasan tamu lain
        </a>
    </section>
</x-site-layout>
