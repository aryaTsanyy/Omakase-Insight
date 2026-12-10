{{--
    Data Tamu admin (Figma: "Admin / 10 Data Tamu" 128:3332, kosong 157:5160).
    Panel kanan = detail tamu terpilih ($selected), termasuk tombol Jadikan member (10b, 154:4221) dan
    kotak "Member aktif sejak …" setelah akun dibuat (10c, 154:4378).
--}}
@use('App\Models\Guest')
@use('App\Models\Reservation')
@php
    $columns = ['Tamu' => 'w-[34%]', 'Pekerjaan' => 'w-[30%]', 'Kunjungan' => 'w-[14%]', 'Terakhir' => 'w-[22%]'];
    $query = $keep ? '?'.http_build_query($keep) : '';
    $date = fn ($value): string => \Illuminate\Support\Carbon::parse($value)->locale('id')->translatedFormat('D j M');
@endphp

<x-admin-layout group="data" page="Data tamu" title="Data tamu">
    {{-- Filter chips --}}
    <nav class="flex flex-wrap gap-2" aria-label="Filter tamu">
        @foreach ($filters as $key => $label)
            <a
                href="{{ route('admin.guests.index', array_filter(['filter' => $key === 'semua' ? null : $key, 'q' => $search])) }}"
                @class([
                    'rounded-2xl border px-[14px] py-[7px] text-label font-medium transition',
                    'border-espresso bg-espresso text-ink-inverse' => $filter === $key,
                    'border-line bg-surface text-ink hover:bg-sunken' => $filter !== $key,
                ])
                @if ($filter === $key) aria-current="true" @endif
            >{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-4 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_432px]">
        {{-- Panel / Daftar tamu --}}
        <section class="flex flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Data tamu</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    @if ($search)
                        Hasil pencarian “{{ $search }}”.
                        <a href="{{ route('admin.guests.index', array_filter(['filter' => $filter === 'semua' ? null : $filter])) }}" class="underline underline-offset-2 hover:text-ink">Hapus pencarian</a>
                    @else
                        Latar belakang dan preferensi tamu, dipakai untuk menyiapkan sesi Omakase.
                    @endif
                </p>
            </div>

            @if ($guests->isEmpty())
                {{-- Empty state (157:5160) --}}
                <div class="flex flex-col items-center justify-center gap-2 rounded-[14px] bg-sunken/60 px-6 py-16 text-center">
                    <p class="font-display text-title font-medium text-ink">Belum ada data tamu</p>
                    <p class="max-w-[420px] text-sm text-ink-secondary">
                        @if ($search)
                            Tidak ada tamu dengan nama, nomor, atau kode pass “{{ $search }}”.
                        @elseif ($filter !== 'semua')
                            Tidak ada tamu untuk filter {{ $filters[$filter] }}. Coba filter Semua tamu.
                        @else
                            Tamu tercatat otomatis setelah mengisi data diri di wizard reservasi.
                        @endif
                    </p>
                </div>
            @else
                <div class="-mx-1 overflow-x-auto px-1">
                    <table class="w-full min-w-[560px] table-fixed border-separate border-spacing-y-3 text-left">
                        <thead>
                            <tr class="text-caption text-ink-secondary">
                                @foreach ($columns as $label => $width)
                                    <th scope="col" class="{{ $width }} px-3 font-normal">{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($guests as $guest)
                                @php
                                    $isSelected = $selected?->is($guest);
                                    $href = route('admin.guests.show', ['guest' => $guest] + $keep);
                                    $cell = 'h-[44px] border-y px-3 text-sm first:rounded-l-xl first:border-l last:rounded-r-xl last:border-r';
                                @endphp
                                <tr
                                    @class(['cursor-pointer transition', 'bg-sunken' => $isSelected, 'hover:bg-sunken/60' => ! $isSelected])
                                    onclick="window.location='{{ $href }}'"
                                >
                                    <td @class([$cell, 'truncate', 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>
                                        <a href="{{ $href }}" class="text-ink focus:underline focus:outline-none" @if ($isSelected) aria-current="true" @endif>{{ $guest->name }}</a>
                                        @if ($guest->user_id)
                                            <span class="ml-1 text-caption text-ink-secondary">· member</span>
                                        @endif
                                    </td>
                                    <td @class([$cell, 'truncate text-ink', 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>{{ $guest->background ?: '—' }}</td>
                                    <td @class([$cell, 'text-ink', 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>{{ $guest->visits_count }}x</td>
                                    <td @class([$cell, 'text-ink', 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>{{ $guest->last_visit_date ? $date($guest->last_visit_date) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between gap-4 text-caption text-ink-secondary">
                    <p>Menampilkan {{ $guests->count() }} dari {{ $guests->total() }} tamu</p>
                    @if ($guests->hasPages())
                        <div class="flex items-center gap-2">
                            @if ($guests->onFirstPage())
                                <span class="px-1 text-ink-disabled" aria-hidden="true">‹</span>
                            @else
                                <a href="{{ $guests->previousPageUrl() }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Halaman sebelumnya">‹</a>
                            @endif
                            <span>Halaman {{ $guests->currentPage() }} dari {{ $guests->lastPage() }}</span>
                            @if ($guests->hasMorePages())
                                <a href="{{ $guests->nextPageUrl() }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Halaman berikutnya">›</a>
                            @else
                                <span class="px-1 text-ink-disabled" aria-hidden="true">›</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- Panel / Detail tamu --}}
        @if ($selected)
            @php
                $member = $selected->user;
                $present = $selected->presentVisitsCount();
                $whatsApp = strlen(Guest::normalizePhone($selected->phone)) >= 10 ? 'https://wa.me/'.Guest::normalizePhone($selected->phone) : null;
                $reopen = old('_dialog');
                // Errors show inside the dialog that failed; when that dialog is gone (guest already a member) they show here.
                $errorsInPanel = $errors->any() && ! ($reopen === 'guest-notes' || ($reopen === 'make-member' && $selected->canBecomeMember()));
            @endphp
            <aside class="flex flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass" aria-labelledby="guest-title">
                <div>
                    <h2 id="guest-title" class="font-display text-title font-medium text-ink">{{ $selected->name }}</h2>
                    <p class="mt-1 text-sm text-ink-secondary">{{ Guest::phoneLabel($selected->phone) }} · bergabung {{ $selected->created_at->locale('id')->translatedFormat('j M Y') }}</p>
                </div>

                @if ($errorsInPanel)
                    <div class="rounded-xl border border-danger/40 bg-danger/10 px-3 py-2 text-caption text-danger" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col gap-2">
                    <p class="text-caption uppercase text-ink-secondary">Latar belakang</p>
                    <p class="text-sm leading-relaxed text-ink">{{ $selected->notes ?: ($selected->background ?: 'Belum ada catatan tentang tamu ini.') }}</p>
                </div>

                <div class="flex flex-col gap-2">
                    <p class="text-caption uppercase text-ink-secondary">Preferensi bahan minuman</p>
                    @if ($selected->preferences)
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($selected->preferences as $preference)
                                <li class="rounded-2xl border border-line bg-sunken px-[10px] py-[5px] text-label font-medium text-ink">{{ $preference }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-ink-secondary">Belum ada preferensi.</p>
                    @endif
                </div>

                <div class="flex flex-col gap-2">
                    <p class="text-caption uppercase text-ink-secondary">Riwayat reservasi</p>
                    @forelse ($selected->latestReservations as $reservation)
                        @php
                            $status = match ($reservation->attendance) {
                                'present' => 'Hadir',
                                'absent' => 'Tidak hadir',
                                default => $reservation->adminStatus()[0],
                            };
                        @endphp
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <span class="text-ink">{{ $reservation->date->locale('id')->translatedFormat('D j M') }} · {{ $reservation->service_type === Reservation::SERVICE_OMAKASE ? 'Omakase' : 'Daily café' }} {{ substr($reservation->start_time, 0, 5) }}</span>
                            <span class="text-ink-secondary">{{ $status }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-secondary">Belum ada reservasi.</p>
                    @endforelse
                </div>

                {{-- Status member --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-line bg-sunken px-[14px] py-3">
                    @if ($member)
                        <div>
                            <p class="text-label font-medium text-ink">Member {{ $member->is_active ? 'aktif' : 'nonaktif' }} sejak {{ $member->created_at->locale('id')->translatedFormat('j M') }}</p>
                            <p class="text-caption text-ink-secondary">{{ $member->hasSetPassword() ? 'Kata sandi sudah diatur' : 'Tautan atur sandi sudah dikirim' }}</p>
                        </div>
                        @if (Route::has('admin.members.show'))
                            <a href="{{ route('admin.members.show', $member) }}" class="rounded-xl bg-espresso px-[14px] py-[9px] text-label font-medium text-ink-inverse transition hover:opacity-90">Kelola ›</a>
                        @endif
                    @elseif ($selected->canBecomeMember())
                        <div>
                            <p class="text-label font-medium text-ink">Belum menjadi member</p>
                            <p class="text-caption text-ink-secondary">Memenuhi syarat: {{ $present }} kunjungan hadir</p>
                        </div>
                        <button type="button" @click="$dispatch('open-dialog', 'make-member')" class="rounded-xl bg-espresso px-[14px] py-[9px] text-label font-medium text-ink-inverse transition hover:opacity-90">Jadikan member</button>
                    @else
                        <div>
                            <p class="text-label font-medium text-ink">Belum menjadi member</p>
                            <p class="text-caption text-ink-secondary">Belum memenuhi syarat: perlu {{ Guest::MIN_PRESENT_VISITS_FOR_MEMBER }} kunjungan hadir</p>
                        </div>
                        <button type="button" disabled class="cursor-not-allowed rounded-xl border border-line px-[14px] py-[9px] text-label font-medium text-ink-disabled">Jadikan member</button>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="$dispatch('open-dialog', 'guest-notes')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Ubah catatan</button>
                    @if ($whatsApp)
                        <a href="{{ $whatsApp }}" target="_blank" rel="noopener" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Hubungi via WhatsApp</a>
                    @else
                        <span class="cursor-not-allowed rounded-xl border border-line px-4 py-[10px] text-label text-ink-disabled" aria-disabled="true">Hubungi via WhatsApp</span>
                    @endif
                </div>
            </aside>

            {{-- Dialog / Jadikan member (154:4341) --}}
            @if ($selected->canBecomeMember())
                <x-admin.dialog name="make-member" :title="'Jadikan '.$selected->name.' member?'" :show="$reopen === 'make-member'">
                    <p class="mt-3 text-sm text-ink-secondary">Data diambil dari Data tamu. Akun langsung aktif dan tamu menerima tautan atur kata sandi lewat email.</p>

                    <form method="POST" action="{{ route('admin.guests.make-member', $selected).$query }}" class="mt-4 flex flex-col gap-4" novalidate>
                        @csrf
                        <input type="hidden" name="_dialog" value="make-member">
                        @php $dialog = 'make-member'; @endphp

                        @error('guest')
                            <p class="rounded-xl border border-danger/40 bg-danger/10 px-3 py-2 text-caption text-danger" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="grid gap-4 sm:grid-cols-2">
                            @include('admin.guests._field', ['name' => 'name', 'label' => 'Nama lengkap', 'value' => $selected->name, 'required' => true, 'maxlength' => 100])
                            @include('admin.guests._field', ['name' => 'phone', 'label' => 'Nomor WhatsApp', 'value' => Guest::phoneLabel($selected->phone), 'required' => true, 'inputmode' => 'tel'])
                        </div>
                        @include('admin.guests._field', ['name' => 'email', 'label' => 'Email (untuk tautan atur kata sandi)', 'value' => $selected->email, 'type' => 'email', 'required' => true, 'maxlength' => 255])
                        <div class="grid gap-4 sm:grid-cols-2">
                            @include('admin.guests._field', ['name' => 'background', 'label' => 'Pekerjaan', 'value' => $selected->background, 'maxlength' => 255])
                            @include('admin.guests._field', ['name' => 'preferences', 'label' => 'Preferensi minuman', 'value' => implode(', ', $selected->preferences ?? []), 'maxlength' => 200, 'placeholder' => 'Pisahkan dengan koma'])
                        </div>

                        <div class="rounded-[14px] border border-line bg-sunken px-[14px] py-3">
                            <p class="text-label font-medium text-ink">Memenuhi syarat: {{ $present }} kunjungan hadir</p>
                            <p class="text-caption text-ink-secondary">Akun dapat dinonaktifkan kapan saja di Kelola membership.</p>
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" @click="$dispatch('close-dialog')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Batal</button>
                            <button type="submit" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Buat akun member</button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endif

            {{-- Dialog / Ubah catatan --}}
            <x-admin.dialog name="guest-notes" :title="'Catatan '.$selected->name" :show="$reopen === 'guest-notes'">
                <p class="mt-3 text-sm text-ink-secondary">Dibaca brewer sebelum sesi Omakase dimulai.</p>

                <form method="POST" action="{{ route('admin.guests.update', $selected).$query }}" class="mt-4 flex flex-col gap-4" novalidate>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_dialog" value="guest-notes">
                    @php $dialog = 'guest-notes'; @endphp

                    <div class="grid gap-4 sm:grid-cols-2">
                        @include('admin.guests._field', ['name' => 'background', 'label' => 'Pekerjaan', 'value' => $selected->background, 'maxlength' => 255])
                        @include('admin.guests._field', ['name' => 'preferences', 'label' => 'Preferensi minuman', 'value' => implode(', ', $selected->preferences ?? []), 'maxlength' => 200, 'placeholder' => 'Pisahkan dengan koma'])
                    </div>
                    @include('admin.guests._field', ['name' => 'notes', 'label' => 'Latar belakang', 'value' => $selected->notes, 'type' => 'textarea', 'maxlength' => 1000])

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="$dispatch('close-dialog')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Batal</button>
                        <button type="submit" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Simpan catatan</button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    </div>

    <x-admin.toast />
</x-admin-layout>
