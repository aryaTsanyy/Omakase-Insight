<x-guest-layout>
    <x-slot:title>Konfirmasi</x-slot:title>
    <x-slot:italic>kata sandimu</x-slot:italic>

    <p class="text-base text-ink-secondary">Halaman ini dilindungi. Masukkan kata sandimu sekali lagi untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6">
        @csrf
        <x-input-label for="password" value="Kata sandi" />
        <x-text-input id="password" class="mt-2 block w-full px-4 py-3 text-base" type="password" name="password" required autofocus autocomplete="current-password" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />

        <x-primary-button class="mt-8">Lanjutkan</x-primary-button>
    </form>
</x-guest-layout>
