<?php

use App\Http\Controllers\Auth\AdminPinResetController;
use App\Models\User;
use App\Notifications\PinResetCodeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/*
| Lupa PIN admin (Arya): kode 6 digit lewat email, lalu PIN baru.
*/

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['email' => 'owner@omakase.test']);

    $this->sentCode = function (): string {
        $code = '';
        Notification::assertSentTo($this->admin, PinResetCodeNotification::class, function ($notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        return $code;
    };
});

test('lupa PIN hanya untuk admin yang sudah login', function () {
    $this->get(route('admin.pin.forgot'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.pin.forgot'))->assertForbidden();
});

test('admin membuat PIN baru dengan kode dari email', function () {
    $this->actingAs($this->admin)->get(route('admin.pin.forgot'))->assertOk()->assertSee('Kirim kode')->assertDontSee('owner@omakase.test');

    $this->post(route('admin.pin.send-code'))->assertRedirect(route('admin.pin.forgot'));
    $this->get(route('admin.pin.forgot'))->assertSee('Masukkan kode');

    $this->post(route('admin.pin.verify-code'), ['code' => ($this->sentCode)()])->assertSessionHasNoErrors();
    $this->get(route('admin.pin.forgot'))->assertSee('Buat PIN baru');

    $this->put(route('admin.pin.reset'), ['pin' => '482913', 'pin_confirmation' => '482913'])
        ->assertRedirect(route('admin.dashboard'));

    expect(Hash::check('482913', $this->admin->fresh()->pin))->toBeTrue();
    $this->get(route('admin.dashboard'))->assertOk();
});

test('PIN baru ditolak sebelum kode diverifikasi', function () {
    $oldPin = $this->admin->fresh()->pin;

    $this->actingAs($this->admin)->post(route('admin.pin.send-code'));
    $this->put(route('admin.pin.reset'), ['pin' => '482913', 'pin_confirmation' => '482913'])->assertSessionHasErrors('code');

    expect($this->admin->fresh()->pin)->toBe($oldPin);
});

test('kode salah lima kali harus minta kode baru', function () {
    $this->actingAs($this->admin)->post(route('admin.pin.send-code'));
    $wrong = ($this->sentCode)() === '000000' ? '000001' : '000000';

    foreach (range(1, AdminPinResetController::MAX_ATTEMPTS) as $attempt) {
        $this->post(route('admin.pin.verify-code'), ['code' => $wrong])->assertSessionHasErrors('code');
    }

    $this->get(route('admin.pin.forgot'))->assertSee('Kirim kode');
});

test('kode kedaluwarsa setelah 10 menit', function () {
    $this->actingAs($this->admin)->post(route('admin.pin.send-code'));
    $code = ($this->sentCode)();
    $this->travel(AdminPinResetController::CODE_MINUTES + 1)->minutes();

    $this->post(route('admin.pin.verify-code'), ['code' => $code])->assertSessionHasErrors(['code' => 'Kode sudah kedaluwarsa. Kirim kode baru.']);
});
