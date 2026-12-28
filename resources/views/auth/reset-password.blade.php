<x-guest-layout>
    <x-slot:title>Atur kata sandi</x-slot:title>
    <x-slot:italic>akunmu</x-slot:italic>

    <p class="text-base text-ink-secondary">Pilih kata sandi untuk mulai masuk ke Member Pass.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-2 block w-full px-4 py-3 text-base" type="email" name="email" :value="old('email', $request->email)" required :readonly="filled($request->email)" autocomplete="username" />
            <p class="mt-2 text-caption text-ink-secondary">Dari tautan di email, tidak bisa diubah</p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi baru" />
            <x-text-input id="password" class="mt-2 block w-full px-4 py-3 text-base" type="password" name="password" required autofocus autocomplete="new-password" />
            <p class="mt-2 text-caption text-ink-secondary">Minimal 8 karakter</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input id="password_confirmation" class="mt-2 block w-full px-4 py-3 text-base" type="password" name="password_confirmation" required autocomplete="new-password" />
            <p class="mt-2 text-caption text-ink-secondary">Harus sama dengan kata sandi baru</p>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="mt-2 self-start">Simpan kata sandi</x-primary-button>
    </form>
</x-guest-layout>
