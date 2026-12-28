{{-- Setlist Menu admin: daftar per tab. Contoh dari Arya, dilanjutkan Jani (feat/menu). --}}
<x-admin-layout group="data" page="Setlist Menu">
    <section class="mt-4 rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Setlist Menu</h1>
                <p class="mt-0.5 text-caption text-ink-secondary">Omakase 4 course dan Everyday Menu yang tampil di homepage.</p>
            </div>

            <a href="{{ route('admin.menu.create', ['category' => $tab === 'archived' ? 'omakase' : $tab]) }}" class="rounded-full bg-espresso px-5 py-2.5 text-sm text-ink-inverse transition hover:opacity-90">
                Tambah menu
            </a>
        </div>

        @if (session('success'))
            <p class="mt-4 rounded-xl border border-success/40 bg-success/10 px-4 py-3 text-sm text-ink" role="status">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p class="mt-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">{{ session('error') }}</p>
        @endif

        {{-- Tab: Musim ini / Everyday Menu / Arsip --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
            <nav class="flex flex-wrap gap-2" aria-label="Kategori menu">
                @foreach ($tabs as $key => $label)
                    <a
                        href="{{ route('admin.menu.index', array_merge(['tab' => $key], request()->has('q') ? ['q' => request('q')] : [])) }}"
                        @class([
                            'rounded-full px-4 py-2 text-sm transition',
                            'bg-espresso text-ink-inverse' => $tab === $key,
                            'bg-sunken text-ink hover:bg-line' => $tab !== $key,
                        ])
                        @if ($tab === $key) aria-current="page" @endif
                    >{{ $label }}</a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.menu.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama menu..." class="rounded-xl border border-line bg-page px-3.5 py-2 text-sm text-ink placeholder:text-ink-secondary focus:border-espresso focus:outline-none">
                <button type="submit" class="rounded-xl bg-espresso px-4 py-2 text-sm text-ink-inverse transition hover:opacity-90">Cari</button>
                @if(request('q'))
                    <a href="{{ route('admin.menu.index', ['tab' => $tab]) }}" class="rounded-xl border border-line bg-surface px-3.5 py-2 text-sm text-ink hover:bg-sunken transition">Reset</a>
                @endif
            </form>
        </div>

        @if ($items->isEmpty())
            <p class="mt-6 rounded-xl bg-sunken px-4 py-8 text-center text-sm text-ink-secondary">Belum ada menu di tab {{ $tabs[$tab] }}.</p>
        @else
            {{-- Mobile Card Layout (visible on small screens) --}}
            <div class="mt-6 space-y-4 sm:hidden">
                @foreach ($items as $item)
                    <div class="rounded-2xl border border-line bg-page p-4 shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-block rounded-full bg-sunken px-2.5 py-0.5 text-xs font-medium text-ink-secondary mb-1">Urutan: {{ $item->sort_order }}</span>
                                <h3 class="font-medium text-ink text-base">{{ $item->name }}</h3>
                                @php
                                    $details = collect([$item->brew_method, $item->bean_origin])->filter()->implode(' · ');
                                @endphp
                                @if ($details)
                                    <p class="text-xs text-ink-secondary mt-0.5">{{ $details }}</p>
                                @endif
                            </div>
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs shrink-0',
                                'bg-success/15 text-ink' => is_null($item->archived_at) && $item->is_visible,
                                'bg-sunken text-ink-secondary' => is_null($item->archived_at) && ! $item->is_visible,
                                'bg-warning/15 text-ink' => ! is_null($item->archived_at),
                            ])>
                                @if (! is_null($item->archived_at))
                                    Diarsipkan
                                @elseif ($item->is_visible)
                                    Tampil
                                @else
                                    Disembunyikan
                                @endif
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-sm pt-2 border-t border-line">
                            <div>
                                <span class="text-xs text-ink-secondary block">Harga</span>
                                <span class="font-medium text-ink">{{ $item->price !== null ? 'Rp '.number_format($item->price, 0, ',', '.') : '—' }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.menu.edit', $item) }}" class="rounded-full bg-sunken px-3.5 py-1.5 text-xs font-medium text-espresso hover:bg-line transition">Ubah</a>
                                @if (is_null($item->archived_at))
                                    <form action="{{ route('admin.menu.toggle-visibility', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-sunken px-3.5 py-1.5 text-xs font-medium text-ink hover:bg-line transition">{{ $item->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                    </form>
                                    <form action="{{ route('admin.menu.archive', $item) }}" method="POST" onsubmit="return confirm('Arsipkan menu ini?');">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-warning/10 px-3.5 py-1.5 text-xs font-medium text-warning hover:bg-warning/20 transition">Arsipkan</button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.menu.unarchive', $item) }}" method="POST" onsubmit="return confirm('Pulihkan menu ini?');">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-success/15 px-3.5 py-1.5 text-xs font-medium text-ink hover:bg-success/25 transition">Pulihkan</button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.menu.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus menu ini secara permanen?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full bg-danger/10 px-3.5 py-1.5 text-xs font-medium text-danger hover:bg-danger/20 transition">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Desktop Table Layout (hidden on small screens, visible on sm and above) --}}
            <div class="mt-6 hidden sm:block overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="border-b border-line text-caption uppercase text-ink-secondary">
                        <tr>
                            <th class="py-3 pr-4 font-medium">Urutan</th>
                            <th class="py-3 pr-4 font-medium">Nama</th>
                            <th class="py-3 pr-4 font-medium">Harga</th>
                            <th class="py-3 pr-4 font-medium">Status</th>
                            <th class="py-3 pr-4 font-medium">Aksi</th>
                            {{-- Jani: tambah kolom Aksi (Ubah, Arsipkan, Hapus dengan konfirmasi) --}}
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($items as $item)
                            <tr>
                                <td class="py-3 pr-4 font-display text-ink">{{ $item->sort_order }}</td>
                                <td class="py-3 pr-4">
                                    <p class="font-medium text-ink">{{ $item->name }}</p>
                                    <p class="text-caption text-ink-secondary">{{ collect([$item->brew_method, $item->bean_origin])->filter()->implode(' · ') }}</p>
                                </td>
                                <td class="py-3 pr-4 text-ink">{{ $item->price !== null ? 'Rp '.number_format($item->price, 0, ',', '.') : '—' }}</td>
                                 <td class="py-3 pr-4">
                                     <span @class([
                                         'rounded-full px-3 py-1 text-caption',
                                         'bg-success/15 text-ink' => is_null($item->archived_at) && $item->is_visible,
                                         'bg-sunken text-ink-secondary' => is_null($item->archived_at) && ! $item->is_visible,
                                         'bg-warning/15 text-ink' => ! is_null($item->archived_at),
                                     ])>
                                         @if (! is_null($item->archived_at))
                                             Diarsipkan
                                         @elseif ($item->is_visible)
                                             Tampil
                                         @else
                                             Disembunyikan
                                         @endif
                                     </span>
                                 </td>
                                 <td class="py-3 pr-4">
                                     <div class="flex items-center gap-3 text-sm">
                                         <a href="{{ route('admin.menu.edit', $item) }}" class="text-espresso hover:underline">Ubah</a>
                                         @if (is_null($item->archived_at))
                                             <form action="{{ route('admin.menu.toggle-visibility', $item) }}" method="POST">
                                                 @csrf
                                                 <button type="submit" class="text-ink hover:underline">{{ $item->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                             </form>
                                             <form action="{{ route('admin.menu.archive', $item) }}" method="POST" onsubmit="return confirm('Arsipkan menu ini?');">
                                                 @csrf
                                                 <button type="submit" class="text-warning hover:underline">Arsipkan</button>
                                             </form>
                                         @else
                                             <form action="{{ route('admin.menu.unarchive', $item) }}" method="POST" onsubmit="return confirm('Pulihkan menu ini?');">
                                                 @csrf
                                                 <button type="submit" class="text-espresso font-medium hover:underline">Pulihkan</button>
                                             </form>
                                         @endif
                                         <form action="{{ route('admin.menu.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus menu ini secara permanen?');">
                                             @csrf
                                             @method('DELETE')
                                             <button type="submit" class="text-danger hover:underline">Hapus</button>
                                         </form>
                                     </div>
                                 </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-admin-layout>
