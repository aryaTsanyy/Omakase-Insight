<?php

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;


function memberWithPresentReservation(): array
{
    $member = User::factory()->create();
    $guest = Guest::factory()->create(['user_id' => $member->id]);
    $reservation = Reservation::factory()->create([
        'guest_id' => $guest->id,
        'attendance' => 'present',
    ]);

    return [$member, $reservation];
}

function makeReview(Reservation $reservation, User $user, array $overrides = []): Review
{
    return Review::forceCreate(array_merge([
        'reservation_id' => $reservation->id,
        'user_id' => $user->id,
        'rating' => 5,
        'body' => 'Pengalaman yang sangat menyenangkan.',
        'show_first_name' => true,
        'status' => 'pending',
    ], $overrides));
}

function adminSession(): User
{
    return User::factory()->admin()->create();
}

test('member biasa ditolak dari halaman admin ulasan', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get('/admin/reviews')->assertForbidden();
});

test('admin yang sudah memasukkan PIN bisa membuka daftar ulasan', function () {
    $this->actingAs(adminSession())
        ->withSession(['admin_pin_verified_at' => now()])
        ->get('/admin/reviews')
        ->assertOk();
});

test('admin bisa menyetujui ulasan', function () {
    [$member, $reservation] = memberWithPresentReservation();
    $review = makeReview($reservation, $member);

    $this->actingAs(adminSession())
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.reviews.update', $review), ['action' => 'approve'])
        ->assertRedirect();

    expect($review->fresh()->status)->toBe('approved');
});

test('balasan lebih dari 500 karakter ditolak', function () {
    [$member, $reservation] = memberWithPresentReservation();
    $review = makeReview($reservation, $member);

    $this->actingAs(adminSession())
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.reviews.update', $review), [
            'action' => 'reply',
            'reply' => str_repeat('a', 501),
        ])
        ->assertSessionHasErrors('reply');
});

test('member bisa mengulas reservasinya yang sudah hadir', function () {
    [$member, $reservation] = memberWithPresentReservation();

    $this->actingAs($member)
        ->post('/reviews', [
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'body' => 'Kopinya luar biasa, brewer-nya ramah.',
            'show_first_name' => 1,
        ])
        ->assertRedirect(route('site.reviews.thanks'));

    $this->assertDatabaseHas('reviews', [
        'reservation_id' => $reservation->id,
        'user_id' => $member->id,
        'status' => 'pending',
    ]);
});

test('member tidak bisa mengulas reservasi milik orang lain', function () {
    [, $reservation] = memberWithPresentReservation();
    $orangLain = User::factory()->create();

    $this->actingAs($orangLain)
        ->post('/reviews', [
            'reservation_id' => $reservation->id,
            'rating' => 4,
            'body' => 'Ini bukan reservasi saya.',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('reviews', 0);
});

test('satu reservasi hanya boleh satu ulasan', function () {
    [$member, $reservation] = memberWithPresentReservation();
    makeReview($reservation, $member);

    $this->actingAs($member)
        ->post('/reviews', [
            'reservation_id' => $reservation->id,
            'rating' => 3,
            'body' => 'Ulasan kedua untuk reservasi yang sama.',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('reviews', 1);
});

test('cerita kurang dari 10 karakter ditolak', function () {
    [$member, $reservation] = memberWithPresentReservation();

    $this->actingAs($member)
        ->post('/reviews', [
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'body' => 'Bagus',
        ])
        ->assertSessionHasErrors('body');
});

test('API ulasan hanya menampilkan yang disetujui dan tanpa data pribadi', function () {
    [$member, $reservation] = memberWithPresentReservation();
    makeReview($reservation, $member, ['status' => 'approved', 'approved_at' => now()]);

    [$member2, $reservation2] = memberWithPresentReservation();
    makeReview($reservation2, $member2, ['status' => 'pending']);

    $this->getJson('/api/reviews')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonMissingPath('data.0.email')
        ->assertJsonStructure(['data' => [['id', 'rating', 'body', 'reviewer', 'service']]]);
});
test('admin bisa menyembunyikan ulasan dan approved_at dikosongkan', function () {
    [$member, $reservation] = memberWithPresentReservation();
    $review = makeReview($reservation, $member, [
        'status' => 'approved',
        'approved_at' => now(),
    ]);

    $this->actingAs(adminSession())
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.reviews.update', $review), ['action' => 'hide'])
        ->assertRedirect();

    $review->refresh();

    expect($review->status)->toBe('hidden');
    expect($review->approved_at)->toBeNull();
});

test('admin bisa membalas ulasan', function () {
    [$member, $reservation] = memberWithPresentReservation();
    $review = makeReview($reservation, $member);

    $this->actingAs(adminSession())
        ->withSession(['admin_pin_verified_at' => now()])
        ->put(route('admin.reviews.update', $review), [
            'action' => 'reply',
            'reply' => 'Terima kasih sudah datang.',
        ])
        ->assertRedirect();

    $review->refresh();

    expect($review->reply)->toBe('Terima kasih sudah datang.');
    expect($review->replied_at)->not->toBeNull();
});

test('admin bisa menghapus ulasan', function () {
    [$member, $reservation] = memberWithPresentReservation();
    $review = makeReview($reservation, $member);

    $this->actingAs(adminSession())
        ->withSession(['admin_pin_verified_at' => now()])
        ->delete(route('admin.reviews.destroy', $review))
        ->assertRedirect(route('admin.reviews.index'));

    $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
});
test('API ulasan bisa difilter berdasarkan rating', function () {
    [$member1, $reservation1] = memberWithPresentReservation();
    makeReview($reservation1, $member1, [
        'status' => 'approved',
        'approved_at' => now(),
        'rating' => 5,
    ]);

    [$member2, $reservation2] = memberWithPresentReservation();
    makeReview($reservation2, $member2, [
        'status' => 'approved',
        'approved_at' => now(),
        'rating' => 3,
    ]);

    $this->getJson('/api/reviews?rating=5')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rating', 5);
});

test('rating di luar 1 sampai 5 ditolak oleh API', function () {
    $this->getJson('/api/reviews?rating=9')
        ->assertStatus(422)
        ->assertJsonValidationErrors('rating');
});

test('pengunjung yang belum login diarahkan ke halaman login', function () {
    [, $reservation] = memberWithPresentReservation();

    $this->get('/reviews/create/'.$reservation->id)->assertRedirect(route('login'));
    $this->get('/reviews/mine')->assertRedirect(route('login'));
});

test('member yang belum hadir tidak bisa membuka form ulasan', function () {
    $member = User::factory()->create();
    $guest = Guest::factory()->create(['user_id' => $member->id]);
    $reservation = Reservation::factory()->create([
        'guest_id' => $guest->id,
        'attendance' => 'pending',
    ]);

    $this->actingAs($member)
        ->get('/reviews/create/'.$reservation->id)
        ->assertForbidden();
});

test('tombol Tulis ulasan hanya muncul untuk kunjungan yang hadir', function () {
    $member = User::factory()->create();
    $guest = Guest::factory()->create(['user_id' => $member->id]);
    $hadir = Reservation::factory()->create([
        'guest_id' => $guest->id,
        'attendance' => 'present',
    ]);
    $belumHadir = Reservation::factory()->create([
        'guest_id' => $guest->id,
        'attendance' => 'pending',
    ]);

    $this->actingAs($member)
        ->get('/reviews/mine')
        ->assertOk()
        ->assertSee('/reviews/create/'.$hadir->id, false)
        ->assertDontSee('/reviews/create/'.$belumHadir->id, false);
});

test('halaman Ulasan saya menampilkan ulasan yang sudah dikirim beserta statusnya', function () {
    [$member, $reservation] = memberWithPresentReservation();
    makeReview($reservation, $member, ['body' => 'Kopinya enak sekali.', 'status' => 'pending']);

    $this->actingAs($member)
        ->get('/reviews/mine')
        ->assertOk()
        ->assertSee('Kopinya enak sekali.')
        ->assertSee('Menunggu persetujuan')
        ->assertDontSee('?>', false);
});

test('homepage hanya menampilkan ulasan yang disetujui', function () {
    [$member1, $reservation1] = memberWithPresentReservation();
    makeReview($reservation1, $member1, [
        'status' => 'approved',
        'approved_at' => now(),
        'body' => 'Ulasan yang sudah disetujui admin.',
    ]);

    [$member2, $reservation2] = memberWithPresentReservation();
    makeReview($reservation2, $member2, [
        'status' => 'pending',
        'body' => 'Ulasan yang masih menunggu admin.',
    ]);

    $this->view('site.reviews._home')
        ->assertSee('Ulasan yang sudah disetujui admin.')
        ->assertDontSee('Ulasan yang masih menunggu admin.');
});
