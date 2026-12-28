<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

test('user seeder creates one admin with the default pin', function () {
    $this->seed(UserSeeder::class);

    $admin = User::where('email', 'admin@omakase.test')->firstOrFail();

    expect($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('000000', $admin->pin))->toBeTrue()
        ->and($admin->pin_changed_at)->toBeNull()
        ->and($admin->is_active)->toBeTrue();
});

test('user seeder creates two members, one still on the temporary password', function () {
    $this->seed(UserSeeder::class);

    expect(User::members()->count())->toBe(2);

    $readyMember = User::where('email', 'member@omakase.test')->firstOrFail();
    $newMember = User::where('email', 'member.baru@omakase.test')->firstOrFail();

    expect($readyMember->password_set_at)->not->toBeNull()
        ->and($newMember->mustChangePassword())->toBeTrue()
        ->and($newMember->password_set_at)->toBeNull();
});

test('seeded admin and member can log in without registering', function (string $email) {
    $this->seed(UserSeeder::class);

    $this->post('/login', [
        'email' => $email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
})->with(['admin@omakase.test', 'member@omakase.test', 'member.baru@omakase.test']);

test('public registration route does not exist', function () {
    $this->get('/register')->assertNotFound();
});
