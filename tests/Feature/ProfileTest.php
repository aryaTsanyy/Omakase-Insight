<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('admin harus memasukkan PIN sebelum membuka atau mengubah profil', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/profile')->assertRedirect(route('admin.pin.create'));
    $this->actingAs($admin)->patch('/profile', ['name' => 'Lain', 'email' => 'lain@example.com'])->assertRedirect(route('admin.pin.create'));

    expect($admin->fresh()->email)->toBe($admin->email);
});

test('akun admin tidak bisa dihapus dari profil', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)->get('/profile')->assertOk()->assertDontSee('Delete Account');
    $this->actingAsAdminWithPin($admin)->delete('/profile', ['password' => 'password'])->assertForbidden();

    expect($admin->fresh())->not->toBeNull();
});
