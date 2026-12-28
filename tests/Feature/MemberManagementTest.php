<?php

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Member account linked to a guest record with the given number of present visits.
 */
function memberWithGuest(array $attributes = [], int $presentVisits = 1): User
{
    $member = User::factory()->create($attributes);
    $guest = Guest::factory()->create(['user_id' => $member->id, 'name' => $member->name, 'phone' => $member->phone, 'email' => $member->email]);
    Reservation::factory()->count($presentVisits)->present()->create(['guest_id' => $guest->id]);

    return $member;
}

test('kelola membership hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->get(route('admin.members.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.members.index'))->assertForbidden();
    $this->actingAsAdminWithPin()->get(route('admin.members.index'))->assertOk()->assertSee('Kelola membership');
});

test('tab aktif dan dinonaktifkan memisahkan member, admin tidak ikut', function () {
    memberWithGuest(['name' => 'Bima Saputra'], presentVisits: 2);
    User::factory()->temporaryPassword()->create(['name' => 'Kirana Dewi']);
    User::factory()->inactive()->create(['name' => 'Rara Anggraini']);
    $admin = User::factory()->admin()->create(['name' => 'Owner Omakase']);

    $this->actingAsAdminWithPin($admin)
        ->get(route('admin.members.index'))
        ->assertOk()
        ->assertSee('Bima Saputra')
        ->assertSee('Baru · belum ganti sandi')
        ->assertDontSee('Rara Anggraini')
        ->assertSee('2 member aktif · 1 dinonaktifkan');

    $this->actingAsAdminWithPin($admin)
        ->get(route('admin.members.index', ['tab' => 'nonaktif']))
        ->assertOk()
        ->assertSee('Rara Anggraini')
        ->assertDontSee('Bima Saputra');

    $this->actingAsAdminWithPin($admin)->get(route('admin.members.show', $admin))->assertNotFound();
});

test('admin mengubah data dan tier member, data tamu ikut diperbarui', function () {
    $member = memberWithGuest();

    $this->actingAsAdminWithPin()
        ->patch(route('admin.members.update', $member), [
            'name' => 'Bima Saputra',
            'email' => 'Bima.Baru@Email.com',
            'phone' => '0812 3456 7890',
            'tier' => 'Gold',
        ])
        ->assertRedirect(route('admin.members.show', $member));

    expect($member->fresh())
        ->name->toBe('Bima Saputra')
        ->email->toBe('bima.baru@email.com')
        ->phone->toBe('6281234567890')
        ->tier->toBe('Gold');
    expect($member->guest->fresh())
        ->name->toBe('Bima Saputra')
        ->phone->toBe('6281234567890');
});

test('ubah data member divalidasi di server', function () {
    $member = memberWithGuest();
    User::factory()->create(['email' => 'dipakai@email.com']);
    Guest::factory()->create(['phone' => '6281299990000']);

    $this->actingAsAdminWithPin()
        ->patch(route('admin.members.update', $member), [
            'name' => '',
            'email' => 'dipakai@email.com',
            'phone' => '081299990000',
            'tier' => str_repeat('a', 31),
        ])
        ->assertSessionHasErrors([
            'name' => 'Nama lengkap wajib diisi.',
            'email' => 'Email ini sudah dipakai akun lain.',
            'phone' => 'Nomor WhatsApp ini sudah dipakai tamu lain.',
            'tier' => 'Tier maksimal 30 karakter.',
        ]);
});

test('nonaktifkan akun menolak login tanpa membatalkan reservasi, lalu bisa diaktifkan lagi', function () {
    $member = memberWithGuest(['email' => 'bima@email.com']);
    $upcoming = Reservation::factory()->create(['guest_id' => $member->guest->id, 'status' => Reservation::STATUS_CONFIRMED, 'date' => today()->addDays(2)]);

    $this->actingAsAdminWithPin()
        ->patch(route('admin.members.toggle-active', $member))
        ->assertRedirect(route('admin.members.show', $member))
        ->assertSessionHas('success', 'Akun '.$member->name.' dinonaktifkan');

    expect($member->fresh()->is_active)->toBeFalse()
        ->and($upcoming->fresh()->status)->toBe(Reservation::STATUS_CONFIRMED);

    auth()->logout();
    $this->post(route('login'), ['email' => 'bima@email.com', 'password' => 'password']);
    $this->assertGuest();

    $this->actingAsAdminWithPin()->patch(route('admin.members.toggle-active', $member));
    expect($member->fresh()->is_active)->toBeTrue();
});

test('sandi sementara hanya dipasang untuk akun yang belum punya kata sandi', function () {
    $oldMember = User::factory()->withoutPassword()->create();
    $member = User::factory()->create(['password' => 'kopi-pagi-123']);

    $this->actingAsAdminWithPin()
        ->post(route('admin.members.temporary-password', $oldMember))
        ->assertSessionHas('success', 'Sandi sementara '.$oldMember->name.': password');
    expect($oldMember->fresh()->mustChangePassword())->toBeTrue()
        ->and(Hash::check('password', $oldMember->fresh()->password))->toBeTrue();

    $this->actingAsAdminWithPin()
        ->post(route('admin.members.temporary-password', $member))
        ->assertSessionHasErrors('member');
    expect(Hash::check('kopi-pagi-123', $member->fresh()->password))->toBeTrue();
});

test('hapus akun hanya tanpa ulasan, data tamu tetap ada', function () {
    $member = memberWithGuest();
    $guestId = $member->guest->id;
    $reviewer = memberWithGuest();
    Review::factory()->create(['user_id' => $reviewer->id, 'reservation_id' => $reviewer->reservations()->value('reservations.id')]);

    $this->actingAsAdminWithPin()
        ->delete(route('admin.members.destroy', $member))
        ->assertRedirect(route('admin.members.index'));

    $this->assertModelMissing($member);
    expect(Guest::find($guestId))->not->toBeNull()->user_id->toBeNull();

    $this->actingAsAdminWithPin()
        ->delete(route('admin.members.destroy', $reviewer))
        ->assertSessionHasErrors('member');
    $this->assertModelExists($reviewer);
});

test('API members hanya mengirim member aktif tanpa data pribadi', function () {
    $member = memberWithGuest(['member_number' => 'OI-M-0001', 'tier' => 'Gold', 'email' => 'rahasia@email.com'], presentVisits: 2);
    User::factory()->inactive()->create(['member_number' => 'OI-M-0002']);
    User::factory()->admin()->create();

    $this->getJson(route('api.users.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertExactJson(['data' => [[
            'member_number' => 'OI-M-0001',
            'tier' => 'Gold',
            'member_since' => $member->created_at->toDateString(),
            'present_visits' => 2,
        ]]])
        ->assertDontSee('rahasia@email.com')
        ->assertDontSee($member->name);

    $this->getJson(route('api.users.show', 'OI-M-0001'))->assertOk()->assertJsonPath('data.tier', 'Gold');
    $this->getJson(route('api.users.show', 'OI-M-0002'))->assertNotFound()->assertJson(['message' => 'Data tidak ditemukan.']);
    $this->getJson(route('api.users.index', ['tier' => str_repeat('a', 31)]))->assertUnprocessable();
});

test('member yang dinonaktifkan langsung keluar dari akunnya', function () {
    $member = User::factory()->create();
    $this->actingAs($member)->get(route('site.member.pass'))->assertOk();

    $member->update(['is_active' => false]);

    $this->get(route('site.member.pass'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('akun admin tidak bisa diubah lewat URL member, juga saat route di-cache', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAsAdminWithPin($admin)->patch(route('admin.members.toggle-active', $admin->id))->assertNotFound();

    expect($admin->fresh()->is_active)->toBeTrue()
        ->and(file_get_contents(base_path('routes/admin/users.php')))->not->toContain('Route::bind');
});
