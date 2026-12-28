<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

/** HTML navbar customer dari sebuah halaman. */
function siteHeader(TestResponse $response): string
{
    return str($response->assertOk()->getContent())->between('<header', '</header>')->value();
}

test('guests see the site layout with the member login button', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Masuk Member')
        ->assertSee('Reservasi')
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

test('homepage, login, and reservation pages share the same navbar', function () {
    // Warna boleh berbeda per tema, tetapi isi dan tujuan link harus sama.
    $navbar = fn (string $url): array => str(siteHeader($this->get($url)))
        ->matchAll('/href="[^"]+"|>\s*[^<>\s][^<>]*</')->map(fn (string $part): string => trim($part, "<> \n"))->all();

    expect($navbar(route('login')))->toBe($navbar('/'))
        ->and($navbar(route('site.reservations.create')))->toBe($navbar('/'))
        ->and($navbar('/'))->toContain('The Story', 'Omakase', 'Café', 'Visit', 'Masuk Member', 'Reservasi');
});

test('the navbar is dark on the homepage and light on the other customer pages', function () {
    expect(siteHeader($this->get('/')))->toContain('data-theme="dark"')
        ->and(siteHeader($this->get(route('login'))))->toContain('data-theme="light"')
        ->and(siteHeader($this->get(route('site.reservations.create'))))->toContain('data-theme="light"')
        ->and(siteHeader($this->actingAs(User::factory()->create())->get(route('site.member.pass'))))->toContain('data-theme="light"');
});

test('the navbar starts transparent and reacts to scrolling', function () {
    expect(siteHeader($this->get('/')))
        ->toContain('x-data="siteNavbar"', '@scroll.window.passive="onScroll()"', 'data-solid="false"', 'data-motion');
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
