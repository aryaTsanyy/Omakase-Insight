{{-- Check-in tamu, cadangan bila popup di dashboard tidak bisa dipakai --}}
<x-admin-layout group="operasional" page="Check-in">
    <section class="mx-auto mt-12 flex w-full max-w-[560px] flex-col gap-4 rounded-[24px] border border-line bg-surface p-6 shadow-glass-lg">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-title font-medium text-ink">Check-in tamu</h1>
            <p class="text-sm text-ink-secondary">Masukkan kode pass dari tiket tamu.</p>
        </div>

        @include('admin.check-in._form')
        @include('admin.check-in._result')
    </section>
</x-admin-layout>
