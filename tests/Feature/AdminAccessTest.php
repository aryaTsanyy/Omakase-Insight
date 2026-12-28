<?php

use App\Http\Controllers\Auth\AdminPinController;
use App\Http\Middleware\EnsurePinVerified;
use App\Models\User;

test('guests are sent to the login page from admin pages', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.menu.index'))->assertRedirect(route('login'));
});

test('members get 403 on admin pages and the pin page', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($member)->get(route('admin.menu.index'))->assertForbidden();
    $this->actingAs($member)->get(route('admin.pin.create'))->assertForbidden();
});

test('a deactivated admin account gets 403 even with the pin', function () {
    $admin = User::factory()->admin()->create(['is_active' => false]);

    $this->actingAsAdminWithPin($admin)->get(route('admin.dashboard'))->assertForbidden();
});

test('an admin without the pin is sent to the pin page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.menu.index'))->assertRedirect(route('admin.pin.create'));
    $this->actingAs($admin)->get(route('admin.pin.create'))->assertOk()->assertSee('PIN admin');
});

test('the correct pin unlocks admin pages and resets failed attempts', function () {
    $admin = User::factory()->admin()->create();
    $admin->forceFill(['pin_failed_attempts' => 2])->save();

    $this->actingAs($admin)
        ->post(route('admin.pin.store'), ['pin' => '000000'])
        ->assertRedirect(route('admin.dashboard', absolute: false))
        ->assertSessionHas(EnsurePinVerified::SESSION_KEY);

    expect($admin->fresh()->pin_failed_attempts)->toBe(0);
    $this->get(route('admin.menu.index'))->assertOk();
});

test('a wrong pin shows the remaining attempts', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.pin.create'))
        ->post(route('admin.pin.store'), ['pin' => '123456'])
        ->assertRedirect(route('admin.pin.create'))
        ->assertSessionHasErrors(['pin' => 'PIN salah. Sisa percobaan: '.(AdminPinController::MAX_ATTEMPTS - 1).'.']);

    expect($admin->fresh()->pin_failed_attempts)->toBe(1);
});

test('the pin must be 6 digits', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.pin.store'), ['pin' => '12ab'])
        ->assertSessionHasErrors(['pin' => 'PIN harus 6 digit angka.']);
});

test('too many wrong pins log the admin out', function () {
    $admin = User::factory()->admin()->create();
    $admin->forceFill(['pin_failed_attempts' => AdminPinController::MAX_ATTEMPTS - 1])->save();

    $this->actingAs($admin)
        ->post(route('admin.pin.store'), ['pin' => '999999'])
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect($admin->fresh()->pin_failed_attempts)->toBe(0);
});

test('dashboard sends admins to the admin dashboard and members to their Member Pass', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('site.member.pass'));
});

test('inactive accounts cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Akun dinonaktifkan oleh owner. Hubungi Omakase untuk mengaktifkan kembali.']);

    $this->assertGuest();
});

test('members who have not set a password cannot log in yet', function () {
    $user = User::factory()->withoutPassword()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
