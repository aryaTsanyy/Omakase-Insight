{{--
    Masuk Member (Figma: "Login / Front" 10:496, "Login / Back" 13:1111, "Back Error" 10:532, "Akun dinonaktifkan"
    232:2142). Kartu depan menawarkan masuk atau reservasi; "Saya sudah member" membuka form. Admin memakai form yang sama.
    Setelah gagal login, halaman langsung menampilkan form beserta pesannya.
--}}
@php
    $showForm = $errors->any() || session('status') || request()->boolean('form');
    $field = 'mt-2 block w-full rounded-xl px-4 py-3 text-base';
@endphp

<x-site-layout title="Masuk Member" :wizard="true">
    <div class="flex min-h-[calc(100vh-72px)] flex-col items-center px-4 pb-8" x-data="{ form: @js((bool) $showForm) }">
        <x-site.lanyard />

        <div class="w-full max-w-[440px] rounded-[32px] border border-line bg-surface p-6 shadow-[0_24px_48px_rgba(43,36,31,0.18)] sm:p-8">
            <x-site.logo />

            {{-- Depan --}}
            <div x-show="! form" @if ($showForm) x-cloak @endif class="mt-6">
                <p class="text-overline font-bold uppercase text-ink-secondary">Omakase membership</p>
                <h1 class="mt-2 font-display text-h2 font-light text-ink">Selamat datang</h1>
                <p class="mt-2 text-sm leading-normal text-ink-secondary">Sudah punya akun member, atau mau reservasi sesi Omakase dulu?</p>
                <button type="button" @click="form = true; $nextTick(() => $refs.email.focus())" class="mt-6 w-full rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Saya sudah member</button>
                <a href="{{ route('site.reservations.create') }}" class="mt-6 block w-full rounded-full border border-espresso px-6 py-3 text-center text-sm text-ink transition hover:bg-sunken">Belum member, reservasi dulu</a>
                <p class="mt-6 text-center text-caption text-ink-secondary">Tanpa akun pun bisa. Pilih waktu datangmu dan kami siapkan kursinya.</p>
            </div>

            {{-- Belakang: form --}}
            <div x-show="form" @unless ($showForm) x-cloak @endunless class="mt-6">
                <p class="text-overline font-bold uppercase text-ink-secondary">Member Pass</p>
                <h1 class="mt-2 font-display text-h2 font-light text-ink">Masuk Member</h1>
                <p class="mt-2 text-sm leading-normal text-ink-secondary">Masuk untuk melihat reservasi mendatang dan riwayat kunjunganmu.</p>

                @if (session('status'))
                    <p class="mt-6 rounded-xl border border-line bg-sunken px-4 py-3 text-caption text-ink" role="status">{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <p class="mt-6 rounded-xl border border-danger px-4 py-3 text-caption text-danger" role="alert">{{ $errors->first() }}</p>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-6">
                    @csrf
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" x-ref="email" class="{{ $field }}" type="email" name="email" :value="old('email')" placeholder="nama@email.com" required autocomplete="username" :aria-invalid="$errors->has('email') ? 'true' : 'false'" />

                    <div class="mt-6 flex items-center justify-between">
                        <x-input-label for="password" value="Password" />
                        <a href="{{ route('password.request') }}" class="text-caption text-ink-secondary underline underline-offset-2 hover:text-ink">Lupa password?</a>
                    </div>
                    <x-text-input id="password" class="{{ $field }}" type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password" />

                    <label class="mt-4 flex items-center gap-2 text-caption text-ink-secondary">
                        <input type="checkbox" name="remember" class="rounded border-line-strong bg-surface text-espresso focus:ring-espresso">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="mt-6 w-full rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Masuk</button>
                </form>

                <p class="mt-6 text-center">
                    <button type="button" @click="form = false" class="text-caption text-ink-secondary underline underline-offset-2 hover:text-ink">← Kembali</button>
                </p>
                <p class="mt-6 text-center text-caption text-ink-secondary">Akun member dibuat oleh Omakase setelah kunjunganmu. Tertarik? Tanyakan ke barista.</p>
            </div>
        </div>

        <a href="{{ route('site.reservations.check') }}" class="mt-auto pt-10 text-caption text-ink-secondary underline underline-offset-2 hover:text-ink">Cek Reservasi</a>
    </div>
</x-site-layout>
