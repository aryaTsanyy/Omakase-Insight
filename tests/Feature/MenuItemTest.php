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
