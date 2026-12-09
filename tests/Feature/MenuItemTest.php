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
});

test('api menu dapat diakses dan mengembalikan daftar menu sesuai filter kategori', function () {
    \App\Models\MenuItem::factory()->create([
        'category' => 'omakase',
        'name' => 'Omakase Menu A',
        'sort_order' => 1,
        'is_visible' => true,
        'archived_at' => null,
    ]);
    \App\Models\MenuItem::factory()->create([
        'category' => 'everyday',
        'name' => 'Everyday Menu A',
        'sort_order' => 1,
        'is_visible' => true,
        'archived_at' => null,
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
        ->assertJsonFragment(['name' => 'Omakase Menu A'])
        ->assertJsonFragment(['name' => 'Everyday Menu A'])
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
