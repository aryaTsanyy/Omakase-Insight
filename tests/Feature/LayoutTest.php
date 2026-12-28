<?php

use App\Models\User;

test('guests see the site layout with the member login button', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Masuk Member')
        ->assertSee('Book omakase')
        ->assertSee('Cek reservasi')
        ->assertDontSee('Member Pass');
});

test('logged in members see the member pass button instead of login', function () {
    $member = User::factory()->create();

    $response = $this->actingAs($member)->get('/');

    $response->assertOk()
        ->assertSee('Member Pass')
        ->assertSee(route('site.member.pass'))
        ->assertSee('Keluar')
        ->assertDontSee('Masuk Member');
});

test('admin dashboard uses the admin layout with rail, breadcrumb and profile', function () {
    $admin = User::factory()->admin()->create(['name' => 'Owner Omakase']);

    $response = $this->actingAsAdminWithPin($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Navigasi admin')
        ->assertSee('Cari tamu atau kode pass')
        ->assertSee('Operasional')
        ->assertSee('Setlist Menu')
        ->assertSee('OO')
        ->assertSee('Owner');
});
