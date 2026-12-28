<x-guest-layout>
    <x-slot:title>Ganti kata sandi</x-slot:title>
    <x-slot:italic>pertamamu</x-slot:italic>

    <p class="text-base text-ink-secondary">Kamu masuk dengan sandi sementara. Buat kata sandi sendiri dulu untuk membuka Member Pass.</p>

    <form method="POST" action="{{ route('password.first.update') }}" class="mt-6 flex flex-col gap-5">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="password" value="Kata sandi baru" />
            <x-text-input id="password" class="mt-2 block w-full px-4 py-3 text-base" type="password" name="password" required autofocus autocomplete="new-password" />
            <p class="mt-2 text-caption text-ink-secondary">Minimal 8 karakter</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" class="mt-2 block w-full px-4 py-3 text-base" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <x-primary-button class="mt-2 self-start">Simpan kata sandi</x-primary-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-6">
        @csrf
        <button type="submit" class="text-label text-ink-secondary hover:text-ink">Nanti saja, keluar</button>
    </form>
</x-guest-layout>
