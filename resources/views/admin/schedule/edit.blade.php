<x-admin-layout group="operasional" page="Ubah sesi" title="Ubah sesi Omakase">
    @php
        $sDate = \Illuminate\Support\Carbon::parse($session->date)->format('Y-m-d');
        $sTime = substr((string) $session->start_time, 0, 5);
        $sActiveCount = (int) ($session->active_reservations_count ?? 0);
    @endphp

    <div class="max-w-3xl mx-auto rounded-[24px] border border-line bg-[#FAF7F2] p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
            <div>
                <h1 class="font-display text-2xl font-semibold tracking-tight text-ink">
                    Ubah sesi Omakase
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-ink-secondary">
                    Perbarui jadwal, brewer, topik, atau status buka/tutup sesi.
                </p>
            </div>

            <a
                href="{{ route('admin.schedule.index') }}"
                class="inline-flex items-center gap-1 rounded-full border border-line bg-surface px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition shrink-0"
            >
                &lsaquo; Kembali
            </a>
        </div>

        @if ($sActiveCount > 0)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs sm:text-sm text-amber-900">
                Sesi ini sudah memiliki <strong>{{ $sActiveCount }} reservasi aktif</strong>. Jika ditutup, reservasi yang sudah masuk tetap tersimpan dan Anda diminta menghubungi tamu lebih dulu.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.schedule.update', $session) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="date" value="Tanggal sesi" />
                    <x-text-input
                        id="date"
                        name="date"
                        type="date"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('date', $sDate)"
                        required
                    />
                    <x-input-error :messages="$errors->get('date')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="start_time" value="Jam mulai" />
                    <select
                        id="start_time"
                        name="start_time"
                        required
                        class="mt-1 block w-full rounded-xl border-line bg-surface text-sm text-ink focus:border-espresso focus:ring-espresso"
                    >
                        @foreach (['10:00', '12:30', '15:00'] as $slot)
                            <option value="{{ $slot }}" @selected(old('start_time', $sTime) === $slot)>
                                {{ $slot }} WIB
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="brewer_name" value="Nama brewer" />
                    <x-text-input
                        id="brewer_name"
                        name="brewer_name"
                        type="text"
                        maxlength="100"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('brewer_name', $session->brewer_name)"
                        required
                    />
                    <x-input-error :messages="$errors->get('brewer_name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="shared_topic" value="Topik sesi" />
                    <x-text-input
                        id="shared_topic"
                        name="shared_topic"
                        type="text"
                        maxlength="100"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('shared_topic', $session->shared_topic)"
                        required
                    />
                    <x-input-error :messages="$errors->get('shared_topic')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="duration_minutes" value="Durasi (menit)" />
                    <x-text-input
                        id="duration_minutes"
                        name="duration_minutes"
                        type="number"
                        min="1"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('duration_minutes', $session->duration_minutes ?? 75)"
                    />
                    <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="capacity" value="Kapasitas kursi" />
                    <x-text-input
                        id="capacity"
                        name="capacity"
                        type="number"
                        min="1"
                        max="3"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('capacity', $session->capacity ?? 3)"
                    />
                    <x-input-error :messages="$errors->get('capacity')" class="mt-1" />
                </div>
            </div>

            <div class="rounded-2xl border border-line bg-surface p-4 space-y-3">
                <label for="is_closed" class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                    <input
                        id="is_closed"
                        name="is_closed"
                        type="checkbox"
                        value="1"
                        @checked((bool) old('is_closed', $session->is_closed))
                        class="rounded border-line text-espresso focus:ring-espresso"
                    >
                    <span>Tutup sesi ini (tidak menerima reservasi baru)</span>
                </label>

                <div>
                    <x-input-label for="closed_reason" value="Alasan penutupan (opsional)" />
                    <x-text-input
                        id="closed_reason"
                        name="closed_reason"
                        type="text"
                        maxlength="255"
                        placeholder="Contoh: Acara privat / kalibrasi bar"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('closed_reason', $session->closed_reason)"
                    />
                    <x-input-error :messages="$errors->get('closed_reason')" class="mt-1" />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-4 border-t border-line">
                <button
                    type="submit"
                    form="delete-session-page-form"
                    class="rounded-full border border-red-200 bg-red-50 px-4 py-2 text-xs sm:text-sm font-medium text-red-700 hover:bg-red-100 transition"
                >
                    Hapus sesi
                </button>

                <div class="flex items-center gap-2.5">
                    <a
                        href="{{ route('admin.schedule.index') }}"
                        class="rounded-full border border-line bg-surface px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="rounded-full bg-espresso px-5 py-2 text-xs sm:text-sm font-medium text-ink-inverse hover:opacity-90 transition"
                    >
                        Simpan perubahan
                    </button>
                </div>
            </div>
        </form>

        <form
            id="delete-session-page-form"
            method="POST"
            action="{{ route('admin.schedule.destroy', $session) }}"
            onsubmit="return confirm('{{ $sActiveCount > 0 ? 'Sesi ini memiliki ' . $sActiveCount . ' reservasi aktif dan tidak dapat dihapus. Lanjutkan?' : 'Yakin ingin menghapus sesi Omakase ini?' }}')"
            class="hidden"
        >
            @csrf
            @method('DELETE')
        </form>
    </div>
</x-admin-layout>