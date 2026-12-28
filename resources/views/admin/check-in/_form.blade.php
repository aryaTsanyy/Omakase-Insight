<form method="GET" action="{{ route('admin.check-in.index') }}" class="flex flex-wrap gap-2">
    <label for="code" class="sr-only">Kode pass</label>
    <input
        id="code"
        name="code"
        value="{{ old('code', $code) }}"
        placeholder="OI-1204-37"
        autocomplete="off"
        autofocus
        aria-invalid="{{ json_encode($state === 'not_found' || $errors->has('code')) }}"
        class="h-[42px] min-w-0 flex-1 rounded-xl border border-line-strong bg-sunken px-3 text-label font-medium uppercase text-ink placeholder:normal-case placeholder:text-ink-disabled focus:border-espresso focus:ring-0 aria-[invalid=true]:border-danger"
    >
    <button type="submit" class="h-[42px] rounded-xl bg-espresso px-4 text-label font-medium text-ink-inverse transition hover:opacity-90">Cek kode</button>
    <button type="button" disabled title="Pindai QR menyusul, untuk sekarang ketik kode" class="h-[42px] cursor-not-allowed rounded-xl border border-line-strong px-4 text-label text-ink opacity-50">Pindai QR</button>
</form>
