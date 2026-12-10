{{--
    Form tambah Setlist Menu. Contoh dari Arya, dilanjutkan Jani (feat/menu):
    pakai view yang sama untuk edit dengan action admin.menu.update + @method('PUT').
--}}
@php
    $field = 'mt-1 block w-full rounded-xl border-line bg-page px-3.5 py-2.5 text-sm text-ink focus:border-espresso focus:ring-espresso';
@endphp

<x-admin-layout group="data" page="Setlist Menu" title="{{ $menuItem->exists ? 'Ubah menu' : 'Tambah menu' }}">
    <section class="mt-4 max-w-3xl rounded-[20px] border border-line bg-surface/95 p-4 shadow-glass sm:p-6">
        <a href="{{ route('admin.menu.index', ['tab' => $menuItem->archived_at ? 'archived' : $menuItem->category]) }}" class="text-caption text-ink-secondary hover:text-ink">← Kembali ke Setlist Menu</a>
        <h1 class="mt-2 font-display text-title font-medium text-ink">{{ $menuItem->exists ? 'Ubah menu' : 'Tambah menu' }}</h1>

        <form method="POST" action="{{ $menuItem->exists ? route('admin.menu.update', $menuItem) : route('admin.menu.store') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
            @csrf
            @if ($menuItem->exists)
                @method('PUT')
            @endif

            <div class="sm:col-span-2">
                <label for="name" class="text-label font-medium text-ink">Nama menu</label>
                <input id="name" name="name" type="text" maxlength="100" required value="{{ old('name', $menuItem->name ?? '') }}" class="{{ $field }}">
                @error('name') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="category" class="text-label font-medium text-ink">Kategori</label>
                <select id="category" name="category" required class="{{ $field }}">
                    @foreach (\App\Models\MenuItem::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $menuItem->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sort_order" class="text-label font-medium text-ink">Urutan</label>
                <input id="sort_order" name="sort_order" type="number" min="1" required value="{{ old('sort_order', $menuItem->sort_order ?? '') }}" class="{{ $field }}">
                @error('sort_order') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="price" class="text-label font-medium text-ink">Harga (Rp)</label>
                <input id="price" name="price" type="number" min="0" step="1000" value="{{ old('price', $menuItem->price ?? '') }}" placeholder="Wajib untuk Everyday Menu" class="{{ $field }}">
                @error('price') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="brew_method" class="text-label font-medium text-ink">Metode seduh</label>
                <input id="brew_method" name="brew_method" type="text" maxlength="100" value="{{ old('brew_method', $menuItem->brew_method ?? '') }}" placeholder="V60, Aeropress, Espresso" class="{{ $field }}">
                @error('brew_method') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="bean_origin" class="text-label font-medium text-ink">Asal biji</label>
                <input id="bean_origin" name="bean_origin" type="text" maxlength="100" value="{{ old('bean_origin', $menuItem->bean_origin ?? '') }}" class="{{ $field }}">
                @error('bean_origin') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tasting_notes" class="text-label font-medium text-ink">Tasting notes</label>
                <input id="tasting_notes" name="tasting_notes" type="text" maxlength="255" value="{{ old('tasting_notes', $menuItem->tasting_notes ?? '') }}" class="{{ $field }}">
                @error('tasting_notes') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="text-label font-medium text-ink">Deskripsi</label>
                <textarea id="description" name="description" rows="3" maxlength="1000" class="{{ $field }}">{{ old('description', $menuItem->description ?? '') }}</textarea>
                @error('description') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $menuItem->is_visible)) class="rounded border-line text-espresso focus:ring-espresso">
                    Tampil di homepage
                </label>
                @error('is_visible') <p class="mt-1 text-caption text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="rounded-full bg-espresso px-6 py-2.5 text-sm text-ink-inverse transition hover:opacity-90">Simpan</button>
                <a href="{{ route('admin.menu.index', ['tab' => $menuItem->archived_at ? 'archived' : $menuItem->category]) }}" class="rounded-full border border-line px-6 py-2.5 text-sm text-ink hover:bg-sunken">Batal</a>
            </div>
        </form>
    </section>
</x-admin-layout>
