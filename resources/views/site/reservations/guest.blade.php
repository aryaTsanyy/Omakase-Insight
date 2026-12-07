{{--
    Wizard 03 · Guest Form (Figma: "Non-member / 03 Guest Information (v2)", node 199:936). Untuk member, data terisi otomatis.
    Variabel: $reservation (status hold), $prefill (Guest atau User atau null), $isMember.
--}}
@php
    $phoneValue = $prefill?->phone ? '0'.substr($prefill->phone, 2) : '';
    $field = 'block h-12 w-full rounded-xl border bg-surface px-4 text-sm text-ink placeholder:text-ink-disabled focus:border-line-strong focus:ring-0 read-only:opacity-70';
    $fields = [
        ['name', 'Nama lengkap', 'text', old('name', $prefill?->name), 'Masukkan nama', 'Dipakai untuk konfirmasi reservasi', 'autocomplete="name" maxlength="100" required'],
        ['phone', 'Nomor WhatsApp', 'tel', old('phone', $phoneValue), '+62 8xx xxxx xxxx', $isMember ? 'Nomor member. Hubungi owner untuk mengubahnya.' : 'Dipakai untuk Cek Reservasi', 'autocomplete="tel" required'.($isMember ? ' readonly' : '')],
        ['email', 'Alamat email (opsional)', 'email', old('email', $prefill?->email), 'you@email.com', 'Salinan Session Pass dan kuitansi DP', 'autocomplete="email"'],
        ['background', 'Latar belakang (opsional)', 'text', old('background', $prefill?->background), 'Mis. mahasiswa, desainer', 'Membantu kami memilih topik obrolan', 'maxlength="255"'],
        ['notes', 'Catatan (opsional)', 'text', old('notes', $reservation->notes), 'Alergi, preferensi, atau permintaan lain', 'Kami baca sebelum sesi dimulai', 'maxlength="1000"'],
    ];
@endphp

<x-site-layout title="Data tamu" :wizard="true">
    <div class="mx-auto flex max-w-[1440px] flex-col gap-8 px-4 pb-12 pt-8 lg:px-8">
        @include('site.reservations._steps', ['current' => 3])

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            @include('site.reservations._summary', ['reservation' => $reservation])

            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <div class="flex flex-col gap-2 font-serif text-[40px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">
                    <h1>Tell us who</h1>
                    <p class="italic">we’re pouring for</p>
                </div>

                @include('site.reservations._countdown', ['message' => 'Kursi '.str_replace(', ', ' dan ', $reservation->seatCodes()).' ditahan untukmu selama 10 menit.', 'dot' => true])

                <form id="guest-form" method="POST" action="{{ route('site.reservations.guest.update', $reservation) }}" class="grid gap-6 rounded-[40px] bg-sunken p-6 sm:grid-cols-2 sm:p-8">
                    @csrf
                    @method('PUT')

                    @foreach ($fields as [$name, $label, $type, $value, $placeholder, $help, $attributes])
                        <div @class(['flex flex-col gap-2', 'sm:col-span-2' => $name === 'notes'])>
                            <label for="{{ $name }}" class="text-label font-medium text-ink">{{ $label }}</label>
                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" placeholder="{{ $placeholder }}" {!! $attributes !!}
                                @class([$field, 'border-danger' => $errors->has($name), 'border-line' => ! $errors->has($name)])>
                            @error($name)
                                <p class="text-caption text-danger">{{ $message }}</p>
                            @else
                                <p class="text-caption text-ink-secondary">{{ $help }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="flex flex-col gap-2 sm:col-span-2">
                        <label class="flex cursor-pointer items-start gap-3 text-sm text-ink">
                            <input type="checkbox" name="agree_rules" value="1" @checked(old('agree_rules')) class="mt-0.5 size-5 shrink-0 rounded border-[1.5px] border-line-strong bg-transparent text-espresso focus:ring-espresso">
                            Saya setuju datang tepat waktu (toleransi 10 menit), menaruh ponsel menghadap ke bawah, dan menjaga ketenangan ruangan.
                        </label>
                        @error('agree_rules') <p class="text-caption text-danger">{{ $message }}</p> @enderror
                    </div>
                </form>

                <div class="flex items-center justify-between border-t border-line pt-6">
                    {{-- Kembali melepas kursi yang ditahan, supaya bisa dipilih ulang. --}}
                    <form method="POST" action="{{ route('site.reservations.release', $reservation) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali</button>
                    </form>
                    <button type="submit" form="guest-form" class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Lanjut ke pembayaran</button>
                </div>
            </div>
        </div>
    </div>
</x-site-layout>
