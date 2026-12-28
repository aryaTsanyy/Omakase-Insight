<?php

use App\Models\User;

/*
| Contoh minimal dari PRD bagian 9 (Tes Pest). Jani menambah tes untuk ubah, hapus, arsip,
| validasi, dan API menu di file ini.
*/

test('member ditolak dari halaman admin menu', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get('/admin/menu')->assertForbidden();
});

test('admin bisa menambah menu', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Kopi Susu Gula Aren',
            'price' => 25000,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $this->assertDatabaseHas('menu_items', ['name' => 'Kopi Susu Gula Aren']);
});

test('validasi gagal jika menu omakase aktif melebihi 4', function () {
    $admin = User::factory()->admin()->create();

    // Buat 4 menu omakase aktif
    \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'omakase',
            'name' => 'Menu Omakase Kelima',
            'sort_order' => 5,
            'is_visible' => true,
        ])
        ->assertSessionHasErrors('is_visible');
});

test('update menu omakase yang sudah aktif tidak dianggap sebagai penambahan menu baru', function () {
    $admin = User::factory()->admin()->create();

    $menus = \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $targetMenu = $menus->first();

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $targetMenu), [
            'category' => 'omakase',
            'name' => 'Updated Omakase Name',
            'sort_order' => $targetMenu->sort_order,
            'is_visible' => true,
        ])
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    $this->assertDatabaseHas('menu_items', ['id' => $targetMenu->id, 'name' => 'Updated Omakase Name']);
});

test('menu everyday tetap bisa ditampilkan meskipun sudah ada 4 menu omakase aktif', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Menu Everyday Tambahan',
            'price' => 30000,
            'sort_order' => 1,
            'is_visible' => true,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $this->assertDatabaseHas('menu_items', ['name' => 'Menu Everyday Tambahan']);
});

test('menu omakase yang disembunyikan tidak dihitung dalam batas maksimal', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => false,
        'archived_at' => null,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'omakase',
            'name' => 'Menu Omakase Kelima Aktif',
            'sort_order' => 5,
            'is_visible' => true,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $this->assertDatabaseHas('menu_items', ['name' => 'Menu Omakase Kelima Aktif']);
});

test('menu omakase yang diarsipkan tidak dihitung dalam batas maksimal', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'omakase',
            'name' => 'Menu Omakase Baru Aktif',
            'sort_order' => 5,
            'is_visible' => true,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $this->assertDatabaseHas('menu_items', ['name' => 'Menu Omakase Baru Aktif']);
});

test('menu omakase aktif dapat diubah menjadi tersembunyi meskipun sudah ada 4 menu omakase aktif lainnya', function () {
    $admin = User::factory()->admin()->create();

    $menus = \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $targetMenu = $menus->first();

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $targetMenu), [
            'category' => 'omakase',
            'name' => $targetMenu->name,
            'sort_order' => $targetMenu->sort_order,
            'is_visible' => false,
        ])
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    $this->assertDatabaseHas('menu_items', ['id' => $targetMenu->id, 'is_visible' => false]);

    expect(\App\Models\MenuItem::where('category', 'omakase')->where('is_visible', true)->whereNull('archived_at')->count())->toBe(3);
});

test('admin bisa mengarsipkan menu dan nilai archived_at terisi', function () {
    $admin = User::factory()->admin()->create();

    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.menu.archive', $menu))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    $menu->refresh();
    expect($menu->archived_at)->not->toBeNull();

    $activeItems = \App\Models\MenuItem::where('category', 'omakase')->whereNull('archived_at')->get();
    expect($activeItems->contains($menu))->toBeFalse();

    $archivedItems = \App\Models\MenuItem::archived()->get();
    expect($archivedItems->contains($menu))->toBeTrue();

    // Verifikasi halaman index admin menampilkan status Arsipkan dengan benar pada tab arsip
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.menu.index', ['tab' => 'archived']))
        ->assertSuccessful()
        ->assertSee('Diarsipkan')
        ->assertSee($menu->name);
});

test('api menu dapat diakses dan mengembalikan daftar menu sesuai filter kategori', function () {
    \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Omakase Menu A',
        'sort_order' => 1,
        'is_visible' => true,
        'archived_at' => null,
        'brew_method' => null,
        'bean_origin' => null,
        'tasting_notes' => null,
    ]);
    \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Everyday Menu A',
        'sort_order' => 1,
        'is_visible' => true,
        'archived_at' => null,
        'brew_method' => null,
        'bean_origin' => null,
        'tasting_notes' => null,
    ]);
    \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Hidden Omakase',
        'sort_order' => 2,
        'is_visible' => false,
        'archived_at' => null,
    ]);
    \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Archived Omakase',
        'sort_order' => 3,
        'is_visible' => true,
        'archived_at' => now(),
    ]);

    // Tanpa filter kategori (semua aktif & visible)
    $response = $this->getJson('/api/menu');
    $response->assertSuccessful()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment([
            'name' => 'Omakase Menu A',
            'brew_method' => null,
            'bean_origin' => null,
            'tasting_notes' => null,
        ])
        ->assertJsonFragment([
            'name' => 'Everyday Menu A',
            'brew_method' => null,
            'bean_origin' => null,
            'tasting_notes' => null,
        ])
        ->assertJsonMissing(['name' => 'Hidden Omakase'])
        ->assertJsonMissing(['name' => 'Archived Omakase']);

    // Filter kategori omakase
    $responseOmakase = $this->getJson('/api/menu?category=omakase');
    $responseOmakase->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['name' => 'Omakase Menu A'])
        ->assertJsonMissing(['name' => 'Everyday Menu A']);

    // Filter kategori everyday
    $responseEveryday = $this->getJson('/api/menu?category=everyday');
    $responseEveryday->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['name' => 'Everyday Menu A'])
        ->assertJsonMissing(['name' => 'Omakase Menu A']);

    // Kategori tidak valid
    $responseInvalid = $this->getJson('/api/menu?category=invalid');
    $responseInvalid->assertUnprocessable()
        ->assertJsonValidationErrors('category');
});

test('menu everyday wajib memiliki price saat create dan update', function () {
    $admin = User::factory()->admin()->create();

    // Create tanpa price -> gagal
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Kopi Tanpa Harga',
            'sort_order' => 1,
        ])
        ->assertSessionHasErrors('price');

    // Update tanpa price -> gagal
    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Kopi Seharusnya Berharga',
        'price' => 20000,
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $menu), [
            'category' => 'everyday',
            'name' => 'Kopi Seharusnya Berharga',
            'price' => null,
            'sort_order' => 1,
        ])
        ->assertSessionHasErrors('price');
});

test('menu omakase tidak memerlukan price', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'omakase',
            'name' => 'Omakase Tanpa Harga',
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $this->assertDatabaseHas('menu_items', ['name' => 'Omakase Tanpa Harga']);
});

test('validasi sort_order menolak nilai tidak valid dan menerima nilai valid', function () {
    $admin = User::factory()->admin()->create();

    // Nilai 0 -> gagal
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Menu Test 0',
            'price' => 10000,
            'sort_order' => 0,
        ])
        ->assertSessionHasErrors('sort_order');

    // Nilai -1 -> gagal
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Menu Test Negatif',
            'price' => 10000,
            'sort_order' => -1,
        ])
        ->assertSessionHasErrors('sort_order');

    // Nilai 1.5 -> gagal
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Menu Test Desimal',
            'price' => 10000,
            'sort_order' => 1.5,
        ])
        ->assertSessionHasErrors('sort_order');

    // Nilai 'abc' -> gagal
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Menu Test String',
            'price' => 10000,
            'sort_order' => 'abc',
        ])
        ->assertSessionHasErrors('sort_order');

    // Nilai 1 -> berhasil
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Menu Test Valid',
            'price' => 10000,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $this->assertDatabaseHas('menu_items', ['name' => 'Menu Test Valid']);
});

test('admin bisa menghapus menu dan data tidak ditemukan di database', function () {
    $admin = User::factory()->admin()->create();

    $menuToDelete = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Menu To Delete',
    ]);

    $otherMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Other Menu',
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->delete(route('admin.menu.destroy', $menuToDelete))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    $this->assertDatabaseMissing('menu_items', ['id' => $menuToDelete->id]);
    $this->assertDatabaseHas('menu_items', ['id' => $otherMenu->id]);
});

test('admin bisa menghapus menu yang sudah diarsipkan', function () {
    $admin = User::factory()->admin()->create();

    $archivedMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Archived Menu To Delete',
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->delete(route('admin.menu.destroy', $archivedMenu))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'archived']));

    $this->assertDatabaseMissing('menu_items', ['id' => $archivedMenu->id]);
});

test('pengguna non admin atau member biasa tidak dapat menghapus menu', function () {
    $member = User::factory()->create();

    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Protected Menu',
    ]);

    $this->actingAs($member)
        ->delete(route('admin.menu.destroy', $menu))
        ->assertForbidden();

    $this->assertDatabaseHas('menu_items', ['id' => $menu->id]);
});

test('admin bisa mengedit menu aktif dan menu terarsip tanpa membuat record baru', function () {
    $admin = User::factory()->admin()->create();

    // 1. Edit menu aktif
    $activeMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Old Active Name',
        'sort_order' => 1,
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $initialCount = \App\Models\MenuItem::count();

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $activeMenu), [
            'category' => 'omakase',
            'name' => 'New Active Name',
            'sort_order' => 1,
            'is_visible' => true,
        ])
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    expect(\App\Models\MenuItem::count())->toBe($initialCount);
    $activeMenu->refresh();
    expect($activeMenu->name)->toBe('New Active Name');

    // 2. Edit menu terarsip (nama berubah tapi tetap terarsip dan tidak membuat record baru)
    $archivedMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Old Archived Name',
        'sort_order' => 2,
        'is_visible' => true,
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $archivedMenu), [
            'category' => 'omakase',
            'name' => 'New Archived Name',
            'sort_order' => 2,
            'is_visible' => true,
        ])
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    expect(\App\Models\MenuItem::count())->toBe($initialCount + 1);
    $archivedMenu->refresh();
    expect($archivedMenu->name)->toBe('New Archived Name');
    expect($archivedMenu->archived_at)->not->toBeNull();
});

test('admin bisa memulihkan menu dari arsip dan mengubah visibilitas tanpa duplikasi record', function () {
    $admin = User::factory()->admin()->create();

    $archivedMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Archived To Unarchive',
        'sort_order' => 1,
        'is_visible' => false,
        'archived_at' => now(),
    ]);

    $initialCount = \App\Models\MenuItem::count();

    // 1. Pulihkan menu dari arsip
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.menu.unarchive', $archivedMenu))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    expect(\App\Models\MenuItem::count())->toBe($initialCount);
    $archivedMenu->refresh();
    expect($archivedMenu->archived_at)->toBeNull();
    expect($archivedMenu->is_visible)->toBeFalse(); // Mempertahankan nilai is_visible sebelumnya

    // 2. Ubah visibilitas menjadi tampil (Tampilkan)
    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.menu.toggle-visibility', $archivedMenu))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']));

    expect(\App\Models\MenuItem::count())->toBe($initialCount);
    $archivedMenu->refresh();
    expect($archivedMenu->is_visible)->toBeTrue();
});

test('tombol Tampilkan gagal mengubah visibilitas menu menjadi aktif jika sudah ada 4 menu omakase aktif', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $hiddenMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'is_visible' => false,
        'archived_at' => null,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.menu.toggle-visibility', $hiddenMenu))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']))
        ->assertSessionHas('error', 'Menu Musim ini sudah mencapai batas maksimal 4 menu yang ditampilkan.');

    $hiddenMenu->refresh();
    expect($hiddenMenu->is_visible)->toBeFalse();
});

test('tombol Pulihkan memulihkan menu arsip omakase dengan status tersembunyi jika sudah ada 4 menu omakase aktif', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->count(4)->create([
        'category' => 'omakase',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $archivedMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'is_visible' => false,
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post(route('admin.menu.unarchive', $archivedMenu))
        ->assertRedirect(route('admin.menu.index', ['tab' => 'omakase']))
        ->assertSessionHas('success');

    $archivedMenu->refresh();
    expect($archivedMenu->archived_at)->toBeNull();
    expect($archivedMenu->is_visible)->toBeFalse();
});

test('halaman daftar menu admin menampilkan pesan error dari session', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->withSession([
            'admin_pin_verified_at' => now(),
            'error' => 'Pesan error tes',
        ])
        ->get(route('admin.menu.index'))
        ->assertSuccessful()
        ->assertSee('Pesan error tes');
});

test('api detail menu dapat diakses jika menu visible dan belum diarsipkan', function () {
    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Detail Menu Test',
        'is_visible' => true,
        'archived_at' => null,
    ]);

    $this->getJson('/api/menu/' . $menu->id)
        ->assertSuccessful()
        ->assertJsonFragment([
            'id' => $menu->id,
            'name' => 'Detail Menu Test',
            'category' => 'omakase',
            'is_visible' => true,
        ]);
});

test('api detail menu menghasilkan 404 jika menu tersembunyi', function () {
    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Hidden Menu Test',
        'is_visible' => false,
        'archived_at' => null,
    ]);

    $this->getJson('/api/menu/' . $menu->id)
        ->assertNotFound();
});

test('api detail menu menghasilkan 404 jika menu diarsipkan', function () {
    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Archived Menu Test',
        'is_visible' => true,
        'archived_at' => now(),
    ]);

    $this->getJson('/api/menu/' . $menu->id)
        ->assertNotFound();
});

test('admin bisa mencari menu berdasarkan nama di halaman admin', function () {
    $admin = User::factory()->admin()->create();

    $matchMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Espresso Khas',
        'sort_order' => 1,
        'archived_at' => null,
    ]);

    $otherMenu = \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Matcha Latte',
        'sort_order' => 2,
        'archived_at' => null,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->get(route('admin.menu.index', ['tab' => 'omakase', 'q' => 'Espresso']))
        ->assertSuccessful()
        ->assertSee('Espresso Khas')
        ->assertDontSee('Matcha Latte');
});

test('validasi menolak nama menu yang sudah digunakan saat create', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Kopi Susu Original',
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->post('/admin/menu', [
            'category' => 'everyday',
            'name' => 'Kopi Susu Original',
            'price' => 20000,
            'sort_order' => 1,
        ])
        ->assertSessionHasErrors('name');
});

test('validasi menerima nama menu yang sama saat update menu itu sendiri', function () {
    $admin = User::factory()->admin()->create();

    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Kopi Susu Original',
        'price' => 20000,
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $menu), [
            'category' => 'everyday',
            'name' => 'Kopi Susu Original',
            'price' => 22000,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.menu.index', ['tab' => 'everyday']));

    $this->assertDatabaseHas('menu_items', ['id' => $menu->id, 'price' => 22000]);
});

test('validasi menolak saat mengedit menu dan mengganti nama menjadi nama milik menu lain', function () {
    $admin = User::factory()->admin()->create();

    \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Menu Pertama',
    ]);

    $menu2 = \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Menu Kedua',
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $menu2), [
            'category' => 'everyday',
            'name' => 'Menu Pertama',
            'price' => 20000,
            'sort_order' => 1,
        ])
        ->assertSessionHasErrors('name');
});

test('validasi menerima nama menu baru yang belum digunakan', function () {
    $admin = User::factory()->admin()->create();

    $menu = \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Menu Lama',
        'price' => 20000,
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.menu.update', $menu), [
            'category' => 'everyday',
            'name' => 'Menu Baru Unik',
            'price' => 20000,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('admin.menu.index', ['tab' => 'everyday']));

    $this->assertDatabaseHas('menu_items', ['id' => $menu->id, 'name' => 'Menu Baru Unik']);
});
