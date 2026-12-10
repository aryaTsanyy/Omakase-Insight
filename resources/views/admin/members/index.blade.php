{{--
    Kelola Membership admin (Figma: "Admin / 13 Kelola Membership" 154:4643, dialog nonaktifkan 155:4505,
    toast akun dinonaktifkan 157:6041). Panel kanan = detail member terpilih ($selected).
--}}
@use('App\Models\Guest')
@php
    $columns = ['Member' => 'w-[34%]', 'Sejak' => 'w-[20%]', 'Kunjungan' => 'w-[18%]', 'Status' => 'w-[28%]'];
    $query = $keep ? '?'.http_build_query($keep) : '';
    $statusLabel = fn ($member): string => match (true) {
        ! $member->is_active => 'Dinonaktifkan',
        ! $member->hasSetPassword() => 'Baru · belum atur sandi',
        default => 'Aktif',
    };
@endphp

<x-admin-layout group="membership" page="Kelola membership" title="Kelola membership">
    {{-- Tab --}}
    <nav class="flex flex-wrap gap-2" aria-label="Status akun">
        @foreach ($tabs as $key => $label)
            <a
                href="{{ route('admin.members.index', array_filter(['tab' => $key === 'aktif' ? null : $key, 'q' => $search])) }}"
                @class([
                    'rounded-2xl border px-[14px] py-[7px] text-label font-medium transition',
                    'border-espresso bg-espresso text-ink-inverse' => $tab === $key,
                    'border-line bg-surface text-ink hover:bg-sunken' => $tab !== $key,
                ])
                @if ($tab === $key) aria-current="true" @endif
            >{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-4 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_432px]">
        {{-- Panel / Daftar member --}}
        <section class="flex flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Kelola membership</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    @if ($search)
                        Hasil pencarian “{{ $search }}”.
                        <a href="{{ route('admin.members.index', array_filter(['tab' => $tab === 'aktif' ? null : $tab])) }}" class="underline underline-offset-2 hover:text-ink">Hapus pencarian</a>
                    @else
                        {{ $activeCount }} member aktif{{ $inactiveCount ? ' · '.$inactiveCount.' dinonaktifkan' : '' }}. Akun dibuat dari Data tamu lewat tombol Jadikan member.
                    @endif
                </p>
            </div>

            @if ($members->isEmpty())
                <div class="flex flex-col items-center justify-center gap-2 rounded-[14px] bg-sunken/60 px-6 py-16 text-center">
                    <p class="font-display text-title font-medium text-ink">{{ $tab === 'aktif' ? 'Belum ada member aktif' : 'Tidak ada akun dinonaktifkan' }}</p>
                    <p class="max-w-[420px] text-sm text-ink-secondary">
                        @if ($search)
                            Tidak ada member dengan nama, email, nomor, atau nomor member “{{ $search }}”.
                        @elseif ($tab === 'aktif')
                            Buka Data tamu, pilih tamu yang sudah pernah hadir, lalu tekan Jadikan member.
                        @else
                            Akun yang dinonaktifkan muncul di sini dan bisa diaktifkan kembali kapan saja.
                        @endif
                    </p>
                    @if ($tab === 'aktif' && ! $search)
                        <a href="{{ route('admin.guests.index') }}" class="mt-2 rounded-xl bg-espresso px-4 py-[9px] text-label font-medium text-ink-inverse transition hover:opacity-90">Buka Data tamu</a>
                    @endif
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
                            @foreach ($members as $member)
                                @php
                                    $isSelected = $selected?->is($member);
                                    $href = route('admin.members.show', ['member' => $member] + $keep);
                                    $cell = 'h-[44px] border-y px-3 text-sm text-ink first:rounded-l-xl first:border-l last:rounded-r-xl last:border-r';
                                @endphp
                                <tr
                                    @class(['cursor-pointer transition', 'bg-sunken' => $isSelected, 'hover:bg-sunken/60' => ! $isSelected])
                                    onclick="window.location='{{ $href }}'"
                                >
                                    <td @class([$cell, 'truncate', 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>
                                        <a href="{{ $href }}" class="focus:underline focus:outline-none" @if ($isSelected) aria-current="true" @endif>{{ $member->name }}</a>
                                    </td>
                                    <td @class([$cell, 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>{{ $member->created_at->locale('id')->translatedFormat('j M') }}</td>
                                    <td @class([$cell, 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>{{ $member->visits_count }}x</td>
                                    <td @class([$cell, 'truncate', 'border-espresso' => $isSelected, 'border-line' => ! $isSelected])>{{ $statusLabel($member) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between gap-4 text-caption text-ink-secondary">
                    <p>Menampilkan {{ $members->count() }} dari {{ $members->total() }} member {{ $tab === 'aktif' ? 'aktif' : 'dinonaktifkan' }}</p>
                    @if ($members->hasPages())
                        <div class="flex items-center gap-2">
                            @if ($members->onFirstPage())
                                <span class="px-1 text-ink-disabled" aria-hidden="true">‹</span>
                            @else
                                <a href="{{ $members->previousPageUrl() }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Halaman sebelumnya">‹</a>
                            @endif
                            <span>Halaman {{ $members->currentPage() }} dari {{ $members->lastPage() }}</span>
                            @if ($members->hasMorePages())
                                <a href="{{ $members->nextPageUrl() }}" class="rounded-full px-1 hover:bg-sunken hover:text-ink" aria-label="Halaman berikutnya">›</a>
                            @else
                                <span class="px-1 text-ink-disabled" aria-hidden="true">›</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- Panel / Detail member --}}
        @if ($selected)
            @php
                $firstName = \Illuminate\Support\Str::before($selected->name, ' ');
                $linkSentAt = $selected->hasSetPassword() ? null : $selected->setPasswordLinkSentAt();
                $reopen = old('_dialog');
                $next = $selected->nextReservation;
            @endphp
            <aside class="flex flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass" aria-labelledby="member-title">
                <div>
                    <h2 id="member-title" class="font-display text-title font-medium text-ink">{{ $selected->name }}</h2>
                    <p class="mt-1 break-all text-sm text-ink-secondary">{{ $selected->email }} · {{ Guest::phoneLabel($selected->phone) }}</p>
                </div>

                @if ($errors->any() && $reopen !== 'member-edit')
                    <div class="rounded-xl border border-danger/40 bg-danger/10 px-3 py-2 text-caption text-danger" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <dl class="grid grid-cols-3 gap-2">
                    @foreach ([
                        'Member sejak' => $selected->created_at->locale('id')->translatedFormat('j M'),
                        'Kunjungan' => $selected->visits_count,
                        'Hadir' => $selected->present_visits_count,
                    ] as $label => $value)
                        <div class="flex flex-col gap-1 rounded-[14px] border border-line bg-sunken px-3 py-2.5">
                            <dt class="text-caption text-ink-secondary">{{ $label }}</dt>
                            <dd class="font-display text-title font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="flex flex-col gap-2">
                    <p class="text-caption uppercase text-ink-secondary">Akses akun</p>
                    @foreach ([
                        'Nomor member' => $selected->member_number ?? '—',
                        'Tier' => $selected->tier ?: '—',
                        'Status' => $selected->is_active ? 'Aktif' : 'Dinonaktifkan',
                        'Kata sandi' => $selected->hasSetPassword() ? 'Sudah diatur' : 'Belum diatur',
                        'Tautan atur kata sandi' => $selected->hasSetPassword()
                            ? '—'
                            : ($linkSentAt ? 'Dikirim '.$linkSentAt->locale('id')->translatedFormat('j M, H:i') : 'Belum dikirim'),
                    ] as $label => $value)
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <span class="text-ink-secondary">{{ $label }}</span>
                            <span class="text-right text-ink">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-2">
                    @unless ($selected->hasSetPassword())
                        <form method="POST" action="{{ route('admin.members.resend-link', $selected).$query }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Kirim ulang tautan</button>
                        </form>
                    @endunless
                    @if ($selected->guest)
                        <a href="{{ route('admin.guests.show', $selected->guest) }}" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Lihat di Data tamu</a>
                    @endif
                    <button type="button" @click="$dispatch('open-dialog', 'member-edit')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Ubah data</button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    @if ($selected->is_active)
                        <button type="button" @click="$dispatch('open-dialog', 'member-deactivate')" class="rounded-xl border border-danger px-4 py-[10px] text-label font-medium text-danger transition hover:bg-danger/10">Nonaktifkan akun</button>
                    @else
                        <form method="POST" action="{{ route('admin.members.toggle-active', $selected).$query }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Aktifkan kembali</button>
                        </form>
                    @endif

                    @if ($selected->reviews_count === 0)
                        <button type="button" @click="$dispatch('open-dialog', 'member-delete')" class="px-1 text-caption text-ink-secondary underline underline-offset-2 hover:text-danger">Hapus akun</button>
                    @else
                        <span class="text-caption text-ink-secondary">Sudah menulis ulasan, akun tidak bisa dihapus</span>
                    @endif
                </div>
            </aside>

            {{-- Dialog / Nonaktifkan akun (155:4602) --}}
            @if ($selected->is_active)
                <x-admin.dialog name="member-deactivate" :title="'Nonaktifkan akun '.$selected->name.'?'">
                    <p class="mt-3 text-sm leading-relaxed text-ink-secondary">{{ $firstName }} tidak bisa masuk ke akun membership dan kehilangan akses khusus member. Riwayat reservasinya tetap tersimpan, dan akun bisa diaktifkan lagi kapan saja.</p>
                    <div class="mt-4 rounded-[14px] border border-line bg-sunken px-[14px] py-3">
                        <p class="text-label font-medium text-ink">Reservasi yang sudah dibuat tidak dibatalkan</p>
                        <p class="text-caption text-ink-secondary">
                            @if ($next)
                                Sesi {{ $next->service_type === \App\Models\Reservation::SERVICE_OMAKASE ? 'Omakase' : 'Daily café' }} {{ $next->date->locale('id')->translatedFormat('D j M') }} {{ substr($next->start_time, 0, 5) }} tetap berjalan seperti biasa.
                            @else
                                Tidak ada reservasi mendatang atas nama {{ $firstName }}.
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.members.toggle-active', $selected).$query }}" class="mt-5 flex justify-end gap-2">
                        @csrf
                        @method('PATCH')
                        <button type="button" @click="$dispatch('close-dialog')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Batal</button>
                        <button type="submit" class="rounded-xl bg-danger px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Nonaktifkan akun</button>
                    </form>
                </x-admin.dialog>
            @endif

            {{-- Dialog / Hapus akun --}}
            @if ($selected->reviews_count === 0)
                <x-admin.dialog name="member-delete" :title="'Hapus akun '.$selected->name.'?'">
                    <p class="mt-3 text-sm leading-relaxed text-ink-secondary">Akun member dan nomor {{ $selected->member_number }} dihapus permanen. Data tamu dan riwayat reservasinya tetap ada di Data tamu, dan tamu bisa dijadikan member lagi. Kalau hanya ingin menutup akses, pilih Nonaktifkan akun.</p>
                    <form method="POST" action="{{ route('admin.members.destroy', $selected).$query }}" class="mt-5 flex justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="$dispatch('close-dialog')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Batal</button>
                        <button type="submit" class="rounded-xl bg-danger px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Hapus akun</button>
                    </form>
                </x-admin.dialog>
            @endif

            {{-- Dialog / Ubah data member --}}
            <x-admin.dialog name="member-edit" :title="'Ubah data '.$selected->name" :show="$reopen === 'member-edit'">
                <p class="mt-3 text-sm text-ink-secondary">Nama, email, dan nomor WhatsApp juga diperbarui di Data tamu. Tier boleh dikosongkan.</p>

                <form method="POST" action="{{ route('admin.members.update', $selected).$query }}" class="mt-4 flex flex-col gap-4" novalidate>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_dialog" value="member-edit">
                    @php $dialog = 'member-edit'; @endphp

                    <div class="grid gap-4 sm:grid-cols-2">
                        @include('admin.guests._field', ['name' => 'name', 'label' => 'Nama lengkap', 'value' => $selected->name, 'required' => true, 'maxlength' => 100])
                        @include('admin.guests._field', ['name' => 'phone', 'label' => 'Nomor WhatsApp', 'value' => Guest::phoneLabel($selected->phone), 'required' => true, 'inputmode' => 'tel'])
                    </div>
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_180px]">
                        @include('admin.guests._field', ['name' => 'email', 'label' => 'Email', 'value' => $selected->email, 'type' => 'email', 'required' => true, 'maxlength' => 255])
                        @include('admin.guests._field', ['name' => 'tier', 'label' => 'Tier', 'value' => $selected->tier, 'maxlength' => 30, 'placeholder' => 'Contoh: Regular'])
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="$dispatch('close-dialog')" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Batal</button>
                        <button type="submit" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Simpan</button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    </div>

    {{-- Toast (157:6279): setelah nonaktifkan/aktifkan ada tombol Urungkan --}}
    <x-admin.toast>
        @if (session('undo_toggle') && $selected?->getKey() === session('undo_toggle'))
            <x-slot:action>
                <form method="POST" action="{{ route('admin.members.toggle-active', $selected).$query }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="underline-offset-2 hover:underline">Urungkan</button>
                </form>
            </x-slot:action>
        @endif
    </x-admin.toast>
</x-admin-layout>
