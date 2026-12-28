<x-guest-layout>
    <x-slot:title>Lupa kata</x-slot:title>
    <x-slot:italic>sandimu?</x-slot:italic>

    <p class="text-base text-ink-secondary">Tulis email akunmu. Kami kirim tautan untuk mengatur kata sandi baru.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6">
        @csrf
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" class="mt-2 block w-full px-4 py-3 text-base" type="email" name="email" :value="old('email')" placeholder="nama@email.com" required autofocus autocomplete="username" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />

        <div class="mt-8 flex flex-wrap items-center gap-3">
            <x-primary-button>Kirim tautan</x-primary-button>
            <a href="{{ route('login') }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-surface">Kembali ke halaman masuk</a>
        </div>
    </form>
</x-guest-layout>
