<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Masukkan PIN admin 6 digit untuk membuka dashboard owner.
    </div>

    <form method="POST" action="{{ route('admin.pin.store') }}">
        @csrf

        <div>
            <x-input-label for="pin" value="PIN admin" />
            <x-text-input id="pin" class="mt-1 block w-full tracking-[0.5em]" type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" />
            @error('pin')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-4 flex items-center justify-between">
            <button type="submit" form="pin-logout" class="text-sm text-gray-600 underline hover:text-gray-900">Bukan kamu? Keluar</button>

            <x-primary-button>Buka dashboard</x-primary-button>
        </div>
    </form>

    <form id="pin-logout" method="POST" action="{{ route('logout') }}" class="hidden">
        @csrf
    </form>
</x-guest-layout>
