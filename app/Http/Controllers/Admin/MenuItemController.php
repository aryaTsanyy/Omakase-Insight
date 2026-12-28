<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuItemRequest;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Setlist Menu admin. Contoh dari Arya: daftar (index) + tambah (create, store).
 * Jani melanjutkan edit, update, destroy, aksi Arsip dan Tampil, lalu mengganti
 * ->only([...]) di routes/admin/menu.php menjadi ->except('show').
 */
class MenuItemController extends Controller
{
    /**
     * Tabs of the Setlist Menu page: two categories plus the archive.
     *
     * @var array<string, string>
     */
    public const TABS = MenuItem::CATEGORIES + ['archived' => 'Arsip'];

    /**
     * List the items of one tab, sorted by "Urutan".
     */
    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS)
            ? $request->query('tab')
            : MenuItem::CATEGORY_OMAKASE;

        $items = MenuItem::query()
            ->when(
                $tab === 'archived',
                fn ($query) => $query->archived(),
                fn ($query) => $query->whereNull('archived_at')->category($tab),
            )
            ->when($request->query('q'), fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.menu.index', [
            'tabs' => self::TABS,
            'tab' => $tab,
            'items' => $items,
        ]);
    }

    /**
     * Show the empty form, pre-filled with the tab's category and the next sort order.
     */
    public function create(Request $request): View
    {
        $category = array_key_exists((string) $request->query('category'), MenuItem::CATEGORIES)
            ? $request->query('category')
            : MenuItem::CATEGORY_OMAKASE;

        $menuItem = new MenuItem([
            'category' => $category,
            'is_visible' => true,
            'sort_order' => (int) MenuItem::category($category)->max('sort_order') + 1,
        ]);

        return view('admin.menu.form', ['menuItem' => $menuItem]);
    }

    /**
     * Save a new item from the validated form.
     */
    public function store(MenuItemRequest $request): RedirectResponse
    {
        MenuItem::create($request->validated());

        return redirect()->route('admin.menu.index')->with('success', 'Menu berhasil disimpan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(MenuItem $menu): View
    {
        return view('admin.menu.form', ['menuItem' => $menu]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MenuItemRequest $request, MenuItem $menu): RedirectResponse
    {
        $menu->update($request->validated());

        return redirect()->route('admin.menu.index', ['tab' => $menu->category])
            ->with('success', 'Menu berhasil diperbarui.');
    }

    /**
     * Archive the specified menu item.
     */
    public function archive(MenuItem $menu): RedirectResponse
    {
        $menu->update([
            'archived_at' => now(),
        ]);

        return redirect()->route('admin.menu.index', ['tab' => $menu->category])
            ->with('success', 'Menu berhasil diarsipkan.');
    }

    /**
     * Unarchive the specified menu item.
     */
    public function unarchive(MenuItem $menu): RedirectResponse
    {
        $data = [
            'archived_at' => null,
        ];

        $message = 'Menu berhasil dipulihkan.';

        if ($menu->category === MenuItem::CATEGORY_OMAKASE && MenuItem::omakaseIsFull()) {
            $data['is_visible'] = false;
            $message = 'Menu Musim ini berhasil dipulihkan dalam status disembunyikan karena batas maksimal 4 menu yang ditampilkan sudah tercapai.';
        }

        $menu->update($data);

        return redirect()->route('admin.menu.index', ['tab' => $menu->category])
            ->with('success', $message);
    }

    /**
     * Toggle visibility of the specified menu item.
     */
    public function toggleVisibility(MenuItem $menu): RedirectResponse
    {
        if (!is_null($menu->archived_at)) {
            return redirect()->route('admin.menu.index', ['tab' => 'archived'])
                ->with('error', 'Menu yang diarsipkan tidak dapat diubah visibilitasnya.');
        }

        if (!$menu->is_visible && $menu->category === MenuItem::CATEGORY_OMAKASE && MenuItem::omakaseIsFull()) {
            return redirect()->route('admin.menu.index', ['tab' => $menu->category])
                ->with('error', 'Menu Musim ini sudah mencapai batas maksimal 4 menu yang ditampilkan.');
        }

        $menu->update([
            'is_visible' => !$menu->is_visible,
        ]);

        return redirect()->route('admin.menu.index', ['tab' => $menu->category])
            ->with('success', 'Visibilitas menu berhasil diperbarui.');
    }

    /**
    * Remove the specified resource from storage.
    */
    public function destroy(MenuItem $menu): RedirectResponse
    {
        $tab = $menu->archived_at ? 'archived' : $menu->category;
        $menu->delete();

        return redirect()->route('admin.menu.index', ['tab' => $tab])
            ->with('success', 'Menu berhasil dihapus.');
    }
}
