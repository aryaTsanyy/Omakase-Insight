{{--
    Wizard Daily café 03 · Your details (Figma: "v2 / Your Details / Daily café / Non-member / Desktop", node 205:1407;
    member 212:1686, mobile 206:1561). Untuk member, data terisi otomatis dan nomor WhatsApp terkunci.
    Banner "ditahan 10 menit" di Figma sengaja tidak dipakai: PRD Daily café tanpa hold, kursi dicek ulang saat konfirmasi.
    Variabel: $visit (date, start, hours), $startsAt, $endsAt, $seatCodes, $prefill (Guest atau User atau null), $isMember.
--}}
@php
    $phoneValue = $prefill?->phone ? '0'.substr($prefill->phone, 2) : '';
    $field = 'block h-12 w-full rounded-xl border bg-surface px-4 text-sm text-ink placeholder:text-ink-disabled focus:border-line-strong focus:ring-0 read-only:opacity-70';
    $fields = [
        ['name', 'Nama lengkap', 'text', old('name', $prefill?->name), 'Masukkan nama', 'Dipakai untuk konfirmasi reservasi', 'autocomplete="name" maxlength="100" required'],
        ['phone', 'Nomor WhatsApp', 'tel', old('phone', $phoneValue), '+62 8xx xxxx xxxx', $isMember ? 'Nomor member. Hubungi owner untuk mengubahnya.' : 'Dipakai untuk Cek Reservasi', 'autocomplete="tel" required'.($isMember ? ' readonly' : '')],
        ['email', 'Alamat email (opsional)', 'email', old('email', $prefill?->email), 'you@email.com', 'Salinan Session Pass', 'autocomplete="email"'],
        ['notes', 'Catatan (opsional)', 'text', old('notes'), 'Alergi atau permintaan lain', 'Kami baca sebelum kamu datang', 'maxlength="1000"'],
    ];
    $seatsQuery = [...$visit, 'seats' => $seatCodes];
@endphp

<x-site-layout title="Data tamu Daily café" :wizard="true">
    <div class="mx-auto flex max-w-[1440px] flex-col gap-8 px-4 pb-12 pt-8 lg:px-8">
        @include('site.reservations._steps', ['current' => 3, 'flow' => 'cafe'])

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            @include('site.reservations._summary', [
                'title' => 'Daily café',
                'date' => $startsAt->locale('id')->translatedFormat('D, j M'),
                'time' => $startsAt->format('H:i').' – '.$endsAt->format('H:i').' WIB',
                'seats' => implode(', ', $seatCodes),
                'guests' => (string) count($seatCodes),
                'total' => 'Bayar di tempat',
                'dp' => null,
                'note' => 'Tanpa DP. Pesan menu dan bayar di tempat.',
            ])

            <div class="flex min-w-0 flex-1 flex-col gap-6">
                <div class="flex flex-col gap-2 font-serif text-[40px] leading-[1.05] tracking-[-0.56px] text-ink sm:text-[56px]">
                    <h1>Tell us who</h1>
                    <p class="italic">we’re pouring for</p>
                </div>

                @if ($errors->hasAny(['date', 'start', 'hours', 'seats', 'seats.*']))
                    <div class="rounded-2xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-ink" role="alert">
                        @foreach (['date', 'start', 'hours', 'seats', 'seats.*'] as $key)
                            @foreach ($errors->get($key) as $messages)
                                @foreach ((array) $messages as $message)
                                    <p>{{ $message }}</p>
                                @endforeach
                            @endforeach
                        @endforeach
                    </div>
                @endif

                <form id="cafe-guest-form" method="POST" action="{{ route('site.reservations.cafe.store') }}" class="grid gap-6 rounded-[40px] bg-sunken p-6 sm:grid-cols-2 sm:p-8">
                    @csrf
                    @foreach ($visit as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    @foreach ($seatCodes as $code)
                        <input type="hidden" name="seats[]" value="{{ $code }}">
                    @endforeach

                    @foreach ($fields as [$name, $label, $type, $value, $placeholder, $help, $attributes])
                        <div class="flex flex-col gap-2">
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

                <p class="text-caption text-ink-secondary">Tanpa DP. Menu dipesan dan dibayar di tempat. Kursi baru tercatat setelah kamu menekan Konfirmasi reservasi.</p>

                <div class="flex items-center justify-between border-t border-line pt-6">
                    <a href="{{ route('site.reservations.cafe.seats', $seatsQuery) }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-sunken">Kembali</a>
                    <button type="submit" form="cafe-guest-form" class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Konfirmasi reservasi</button>
                </div>
            </div>
        </div>
    </div>
</x-site-layout>
