{{--
    Cek Reservasi (Figma: "Cek Reservasi / 01 Input" 229:1877 dan "01b Tidak ditemukan" 229:1912).
    Placeholder kode memakai format yang berlaku (OI-MMDD-NN), bukan contoh lama di Figma.
--}}
@php
    $field = 'block h-12 w-full rounded-xl border bg-surface px-4 text-sm text-ink placeholder:text-ink-disabled focus:border-line-strong focus:ring-0';
    $fields = [
        ['code', 'Kode reservasi', 'text', 'OI-1128-07', 'Ada di Session Pass dan pesan konfirmasi', 'autocomplete="off" autocapitalize="characters" maxlength="11"'],
        ['phone', 'Nomor WhatsApp', 'tel', '+62 8xx xxxx xxxx', 'Nomor yang dipakai saat memesan', 'autocomplete="tel" maxlength="20"'],
    ];
@endphp

<x-site-layout title="Cek reservasi" :wizard="true">
    <div class="flex min-h-[calc(100vh-72px)] items-center justify-center px-4 py-12">
        <div class="flex w-full max-w-[560px] flex-col gap-6 rounded-[40px] border border-line bg-sunken p-6 sm:p-12">
            <div class="flex flex-col gap-2">
                <p class="text-overline font-bold uppercase text-ink-secondary">Cek reservasi</p>
                <h1 class="font-serif text-[44px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">Cek reservasimu</h1>
                <p class="text-base text-ink-secondary">Masukkan kode reservasi dan nomor WhatsApp yang kamu pakai saat memesan.</p>
            </div>

            @error('lookup')
                <p class="rounded-[32px] border border-danger px-4 py-3 text-sm text-danger" role="alert">{{ $message }}</p>
            @enderror

            <form id="check-form" method="POST" action="{{ route('site.reservations.check.store') }}" class="flex flex-col gap-4">
                @csrf

                @foreach ($fields as [$name, $label, $type, $placeholder, $help, $attributes])
                    <div class="flex flex-col gap-2">
                        <label for="{{ $name }}" class="text-label font-medium text-ink">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" placeholder="{{ $placeholder }}" required {!! $attributes !!}
                            @class([$field, 'border-danger' => $errors->has($name), 'border-line' => ! $errors->has($name)])>
                        @error($name)
                            <p class="text-caption text-danger">{{ $message }}</p>
                        @else
                            <p class="text-caption text-ink-secondary">{{ $help }}</p>
                        @enderror
                    </div>
                @endforeach
            </form>

            <div class="flex flex-wrap gap-3">
                <button type="submit" form="check-form" class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Cek reservasi</button>
                <a href="{{ route('site.home') }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-surface">Kembali ke beranda</a>
            </div>
        </div>
    </div>
</x-site-layout>
