<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('member baru masuk dengan sandi sementara lalu wajib menggantinya', function () {
    $member = User::factory()->temporaryPassword()->create();

    $this->post(route('login'), ['email' => $member->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($member);

    foreach (['site.member.pass', 'site.member.history', 'profile.edit', 'site.home', 'dashboard'] as $page) {
        $this->get(route($page))->assertRedirect(route('password.first'));
    }

    $this->get(route('password.first'))->assertOk()->assertSee('sandi sementara');

    $this->put(route('password.first.update'), ['password' => 'kopi-pagi-123', 'password_confirmation' => 'kopi-pagi-123'])
        ->assertRedirect(route('dashboard'));

    expect($member->fresh())
        ->hasSetPassword()->toBeTrue()
        ->and(Hash::check('kopi-pagi-123', $member->fresh()->password))->toBeTrue();

    $this->get(route('site.member.pass'))->assertOk();
    $this->get(route('password.first'))->assertRedirect(route('dashboard'));
});

test('kata sandi pertama divalidasi di server', function (array $form, string $message) {
    $member = User::factory()->temporaryPassword()->create();

    $this->actingAs($member)
        ->put(route('password.first.update'), $form)
        ->assertSessionHasErrors(['password' => $message]);

    expect($member->fresh()->mustChangePassword())->toBeTrue();
})->with([
    'kosong' => [['password' => ''], 'Kata sandi baru wajib diisi.'],
    'terlalu pendek' => [['password' => 'kopi', 'password_confirmation' => 'kopi'], 'Kata sandi minimal 8 karakter.'],
    'tidak sama' => [['password' => 'kopi-pagi-123', 'password_confirmation' => 'kopi-sore-123'], 'Ulangi kata sandi yang sama.'],
    'masih sandi sementara' => [['password' => 'password', 'password_confirmation' => 'password'], 'Pilih kata sandi lain, bukan sandi sementara.'],
]);

test('member dengan sandi sementara tetap bisa keluar', function () {
    $this->actingAs(User::factory()->temporaryPassword()->create())->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});

test('member yang sudah ganti sandi dan admin tidak dipaksa', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('site.member.pass'))->assertOk();
    $this->actingAs($member)
        ->put(route('password.first.update'), ['password' => 'kopi-pagi-123', 'password_confirmation' => 'kopi-pagi-123'])
        ->assertForbidden();
    $this->actingAs(User::factory()->admin()->create(['password_set_at' => null]))
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});
