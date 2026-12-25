<x-admin-layout group="operasional" page="Tambah sesi" title="Tambah sesi Omakase">
    <div class="max-w-3xl mx-auto rounded-[24px] border border-line bg-[#FAF7F2] p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
            <div>
                <h1 class="font-display text-2xl font-semibold tracking-tight text-ink">
                    Tambah sesi Omakase baru
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-ink-secondary">
                    Pilih tanggal sesi (tidak di masa lalu) dan salah satu slot batch (10:00, 12:30, atau 15:00 WIB).
                </p>
            </div>

            <a
                href="{{ route('admin.schedule.index') }}"
                class="inline-flex items-center gap-1 rounded-full border border-line bg-surface px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition shrink-0"
            >
                &lsaquo; Kembali
            </a>
        </div>

        <form method="POST" action="{{ route('admin.schedule.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="date" value="Tanggal sesi" />
                    <x-text-input
                        id="date"
                        name="date"
                        type="date"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('date')"
                        required
                    />
                    <x-input-error :messages="$errors->get('date')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="start_time" value="Jam mulai (batch)" />
                    <select
                        id="start_time"
                        name="start_time"
                        required
                        class="mt-1 block w-full rounded-xl border-line bg-surface text-sm text-ink focus:border-espresso focus:ring-espresso"
                    >
                        <option value="">-- Pilih jam mulai --</option>
                        @foreach (['10:00', '12:30', '15:00'] as $batchSlot)
                            <option value="{{ $batchSlot }}" @selected(old('start_time') === $batchSlot)>
                                {{ $batchSlot }} WIB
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
                        placeholder="Contoh: Raka Pratama"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('brewer_name')"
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
                        placeholder="Contoh: Eksplorasi Washed Ethiopia"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('shared_topic')"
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
                        :value="old('duration_minutes', 75)"
                    />
                    <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="capacity" value="Kapasitas kursi (bar)" />
                    <x-text-input
                        id="capacity"
                        name="capacity"
                        type="number"
                        min="1"
                        max="3"
                        class="mt-1 block w-full rounded-xl border-line bg-surface"
                        :value="old('capacity', 3)"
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
                        @checked(old('is_closed'))
                        class="rounded border-line text-espresso focus:ring-espresso"
                    >
                    <span>Tandai sesi ditutup sementara</span>
                </label>

                <div>
                    <x-input-label for="closed_reason" value="Alasan penutupan (opsional)" />
                    <x-text-input
                        id="closed_reason"
                        name="closed_reason"
                        type="text"
                        maxlength="255"
                        placeholder="Diisi bila sesi ditandai tutup"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('closed_reason')"
                    />
                    <x-input-error :messages="$errors->get('closed_reason')" class="mt-1" />
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-4 border-t border-line">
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
                    Simpan sesi
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>