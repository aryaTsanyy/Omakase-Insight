<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
| Ganti PIN admin (Arya, feat/admin-rekap-pin): PIN lama + PIN baru 2 kali, disimpan ter-hash, pengingat PIN bawaan hilang.
*/

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(); // PIN bawaan 000000
});

test('halaman ganti PIN hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.pin.edit'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.pin.edit'))->assertRedirect(route('admin.pin.create'));

    $this->actingAsAdminWithPin($this->admin)->get(route('admin.pin.edit'))->assertOk()->assertSee('Masukkan PIN lama');
});

test('PIN baru tersimpan ter-hash dan pengingat PIN bawaan hilang', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->put(route('admin.pin.update'), ['current_pin' => '000000', 'pin' => '482915', 'pin_confirmation' => '482915'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasNoErrors();

    $this->admin->refresh();
    expect(Hash::check('482915', $this->admin->pin))->toBeTrue()
        ->and($this->admin->pin)->not->toBe('482915');

    $this->get(route('admin.dashboard'))
        ->assertViewHas('reminders', fn (array $reminders): bool => ! in_array('default-pin', array_column($reminders, 'key'), true));
});

test('PIN lama salah, ulangan berbeda, atau PIN sama ditolak', function (array $input, string $field) {
    $this->actingAsAdminWithPin($this->admin)
        ->from(route('admin.pin.edit'))
        ->put(route('admin.pin.update'), $input)
        ->assertRedirect(route('admin.pin.edit'))
        ->assertSessionHasErrors($field);

    expect(Hash::check('000000', $this->admin->refresh()->pin))->toBeTrue();
})->with([
    'PIN lama salah' => [['current_pin' => '111111', 'pin' => '482915', 'pin_confirmation' => '482915'], 'current_pin'],
    'ulangan berbeda' => [['current_pin' => '000000', 'pin' => '482915', 'pin_confirmation' => '482916'], 'pin'],
    'PIN baru sama dengan lama' => [['current_pin' => '000000', 'pin' => '000000', 'pin_confirmation' => '000000'], 'pin'],
    'bukan 6 digit' => [['current_pin' => '000000', 'pin' => '12ab', 'pin_confirmation' => '12ab'], 'pin'],
]);
