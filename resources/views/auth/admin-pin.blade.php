{{-- Langkah kedua login admin (Figma: "Admin / 00 Login · PIN" 146:4158, "PIN salah" 146:4476) --}}
<x-pin-card title="PIN admin" heading="Masuk admin" text="Masukkan PIN 6 digit">
    <x-pin-form :action="route('admin.pin.store')" :fields="['pin']" label="PIN admin" />

    <div class="mt-6 flex items-center gap-6 text-label">
        <a href="{{ route('admin.pin.forgot') }}" class="font-medium text-ink hover:underline">Lupa PIN?</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-ink-secondary hover:text-ink">Bukan kamu? Keluar</button>
        </form>
    </div>
</x-pin-card>
