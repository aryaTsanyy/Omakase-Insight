{{--
    Lupa PIN admin (Figma: 00c kirim kode 161:5514, 00d masukkan kode 161:5677, 00e/00f PIN baru 161:6017).
    $step dari AdminPinResetController: send, code, atau pin. $email sudah disamarkan.
--}}
@if ($step === 'send')
    <x-pin-card title="Lupa PIN" heading="Lupa PIN?" text="Kami kirim kode 6 digit ke email owner untuk membuat PIN baru.">
        <p class="mt-6 w-full rounded-xl border border-line bg-sunken px-4 py-3 text-left text-label font-medium text-ink">{{ $email }}</p>
        @if ($errors->any())
            <p class="mt-3 text-caption text-danger" role="alert">{{ $errors->first() }}</p>
        @endif
        <p class="mt-4 max-w-[320px] text-caption text-ink-secondary">Kode berlaku {{ $minutes }} menit dan hanya dikirim ke email owner yang terdaftar.</p>
        <form method="POST" action="{{ route('admin.pin.send-code') }}" class="mt-6 w-full">
            @csrf
            <button type="submit" class="w-full rounded-xl bg-espresso px-6 py-3 text-label font-medium text-ink-inverse transition hover:opacity-90">Kirim kode</button>
        </form>
        <a href="{{ route('admin.pin.create') }}" class="mt-6 text-label text-ink-secondary underline underline-offset-2 hover:text-ink">Kembali ke PIN</a>
    </x-pin-card>
@elseif ($step === 'code')
    <x-pin-card title="Masukkan kode" heading="Masukkan kode" :text="'Kode 6 digit sudah dikirim ke '.$email">
        <x-pin-form :action="route('admin.pin.verify-code')" :fields="['code']" label="Kode dari email" />
        <form method="POST" action="{{ route('admin.pin.send-code') }}" class="mt-6">
            @csrf
            <button type="submit" class="text-label font-medium text-ink hover:underline">Kirim ulang kode</button>
        </form>
    </x-pin-card>
@else
    <x-pin-card title="PIN baru" heading="Buat PIN baru">
        <x-pin-form :action="route('admin.pin.reset')" method="PUT" :fields="['pin', 'pin_confirmation']" label="PIN baru" :hints="['Pilih PIN 6 digit', 'Ketik PIN yang sama sekali lagi']" />
    </x-pin-card>
@endif
