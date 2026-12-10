<?php

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Facades\Notification;

/*
| Manajemen User (Arya, feat/user): Data Tamu, Jadikan member (syarat 1 kunjungan hadir),
| tautan atur kata sandi pertama, tanpa register publik.
*/

/**
 * Guest with the given number of present visits.
 */
function guestWithVisits(int $presentVisits = 1, array $attributes = []): Guest
{
    $guest = Guest::factory()->create($attributes);

    Reservation::factory()->count($presentVisits)->present()->create(['guest_id' => $guest->id]);

    return $guest;
}

/**
 * Valid "Jadikan member" form for a guest.
 *
 * @return array<string, string>
 */
function makeMemberForm(Guest $guest, array $overrides = []): array
{
    return [
        'name' => $guest->name,
        'phone' => '+62 812-3456-7890',
        'email' => 'bima@email.com',
        'background' => 'Mahasiswa Teknik Industri',
        'preferences' => 'Aceh Gayo, tanpa susu',
        ...$overrides,
    ];
}

test('data tamu hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->get(route('admin.guests.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.guests.index'))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.guests.index'))->assertRedirect(route('admin.pin.create'));
    $this->actingAsAdminWithPin()->get(route('admin.guests.index'))->assertOk()->assertSee('Data tamu');
});

test('data tamu menampilkan kunjungan, detail, dan bisa dicari lewat kode pass', function () {
    $bima = guestWithVisits(2, ['name' => 'Bima Saputra', 'preferences' => ['Aceh Gayo']]);
    guestWithVisits(1, ['name' => 'Nadia Putri']);
    $code = $bima->reservations()->value('code');

    $this->actingAsAdminWithPin()
        ->get(route('admin.guests.show', $bima))
        ->assertOk()
        ->assertSee('Bima Saputra')
        ->assertSee('2x')
        ->assertSee('Aceh Gayo')
        ->assertSee('Memenuhi syarat: 2 kunjungan hadir');

    $this->actingAsAdminWithPin()
        ->get(route('admin.guests.index', ['q' => $code]))
        ->assertOk()
        ->assertSee('Bima Saputra')
        ->assertDontSee('Nadia Putri');
});

test('admin menjadikan tamu member dan tautan atur kata sandi terkirim', function () {
    Notification::fake();
    User::factory()->create(['member_number' => 'OI-M-0007']);
    $guest = guestWithVisits(1, ['name' => 'Bima Saputra']);

    $this->actingAsAdminWithPin()
        ->post(route('admin.guests.make-member', $guest), makeMemberForm($guest))
        ->assertRedirect(route('admin.guests.show', $guest))
        ->assertSessionHas('success', 'Akun member Bima Saputra dibuat');

    $member = User::where('email', 'bima@email.com')->firstOrFail();

    expect($member)
        ->role->toBe(User::ROLE_MEMBER)
        ->member_number->toBe('OI-M-0008')
        ->phone->toBe('6281234567890')
        ->is_active->toBeTrue()
        ->password->toBeNull()
        ->hasSetPassword()->toBeFalse();
    expect($guest->fresh())
        ->user_id->toBe($member->id)
        ->preferences->toBe(['Aceh Gayo', 'tanpa susu']);

    Notification::assertSentTo($member, SetPasswordNotification::class);
    expect($member->setPasswordLinkSentAt())->not->toBeNull();
});

test('jadikan member ditolak tanpa kunjungan hadir atau kalau sudah member', function () {
    Notification::fake();
    $newGuest = guestWithVisits(0);
    Reservation::factory()->create(['guest_id' => $newGuest->id, 'attendance' => 'pending']);
    $alreadyMember = guestWithVisits(1, ['user_id' => User::factory()->create()->id]);

    $this->actingAsAdminWithPin()
        ->post(route('admin.guests.make-member', $newGuest), makeMemberForm($newGuest))
        ->assertSessionHasErrors(['guest' => 'Belum memenuhi syarat: tamu perlu minimal 1 kunjungan hadir.']);

    $this->actingAsAdminWithPin()
        ->post(route('admin.guests.make-member', $alreadyMember), makeMemberForm($alreadyMember, ['email' => 'lain@email.com']))
        ->assertSessionHasErrors('guest');

    expect(User::whereIn('email', ['bima@email.com', 'lain@email.com'])->exists())->toBeFalse();
    Notification::assertNothingSent();
});

test('form jadikan member divalidasi di server dengan pesan bahasa Indonesia', function () {
    User::factory()->create(['email' => 'dipakai@email.com']);
    $guest = guestWithVisits(1);
    Guest::factory()->create(['phone' => '6281299990000']);

    $this->actingAsAdminWithPin()
        ->post(route('admin.guests.make-member', $guest), makeMemberForm($guest, ['name' => '', 'email' => 'dipakai@email.com', 'phone' => '0812-9999-0000']))
        ->assertSessionHasErrors([
            'name' => 'Nama lengkap wajib diisi.',
            'email' => 'Email ini sudah dipakai akun lain.',
            'phone' => 'Nomor WhatsApp ini sudah dipakai tamu lain.',
        ]);

    $this->actingAsAdminWithPin()
        ->post(route('admin.guests.make-member', $guest), makeMemberForm($guest, ['phone' => '12345', 'email' => 'bukan-email']))
        ->assertSessionHasErrors([
            'phone' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
            'email' => 'Format email tidak valid.',
        ]);

    expect($guest->fresh()->user_id)->toBeNull();
});

test('admin mengubah catatan tamu', function () {
    $guest = guestWithVisits(1);

    $this->actingAsAdminWithPin()
        ->patch(route('admin.guests.update', $guest), [
            'background' => 'Dosen',
            'preferences' => 'Floral, , Manual brew, Floral',
            'notes' => 'Suka duduk di B2.',
        ])
        ->assertRedirect(route('admin.guests.show', $guest));

    expect($guest->fresh())
        ->background->toBe('Dosen')
        ->preferences->toBe(['Floral', 'Manual brew'])
        ->notes->toBe('Suka duduk di B2.');
});

test('member mengatur kata sandi pertama lewat tautan lalu bisa masuk', function () {
    Notification::fake();
    $guest = guestWithVisits(1);

    $this->actingAsAdminWithPin()->post(route('admin.guests.make-member', $guest), makeMemberForm($guest));
    auth()->logout();

    $member = User::where('email', 'bima@email.com')->firstOrFail();
    $token = null;
    Notification::assertSentTo($member, SetPasswordNotification::class, function (SetPasswordNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => 'bima@email.com',
        'password' => 'kopi-pagi-123',
        'password_confirmation' => 'kopi-pagi-123',
    ])->assertRedirect(route('login'));

    expect($member->fresh()->hasSetPassword())->toBeTrue();

    $this->post(route('login'), ['email' => 'bima@email.com', 'password' => 'kopi-pagi-123']);
    $this->assertAuthenticatedAs($member->fresh());
});
