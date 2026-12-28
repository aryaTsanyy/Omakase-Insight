<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use App\Services\ReservationAccess;
use App\Services\SeatStatus;
use Database\Seeders\SeatSeeder;

beforeEach(function () {
    $this->seed(SeatSeeder::class);

    $this->session = OmakaseSession::factory()->create([
        'date' => today()->next('Saturday')->toDateString(),
        'start_time' => '10:00:00',
    ]);
});

/**
 * Create an Omakase reservation on the test session occupying the given seats.
 *
 * @param  list<string>  $codes
 * @param  array<string, mixed>  $attributes
 */
function reservationOn(OmakaseSession $session, array $codes, array $attributes = []): Reservation
{
    $reservation = Reservation::factory()->omakase($session)->create($attributes);
    $reservation->seats()->attach(Seat::whereIn('code', $codes)->pluck('id'));

    return $reservation;
}

test('status kursi dihitung dari reservasi: hold aktif, confirmed, dan hold kedaluwarsa', function () {
    reservationOn($this->session, ['B1']);                                                   // hold aktif
    reservationOn($this->session, ['B2'], ['status' => Reservation::STATUS_CONFIRMED]);
    reservationOn($this->session, ['B3'], ['hold_expires_at' => now()->subMinute()]);       // hold habis

    $statuses = app(SeatStatus::class)->forSession($this->session)->pluck('status', 'code');

    expect($statuses->all())->toBe([
        'B1' => SeatStatus::HELD,
        'B2' => SeatStatus::BOOKED,
        'B3' => SeatStatus::AVAILABLE,
    ]);
});

test('sesi yang ditutup membuat semua kursi blocked', function () {
    $this->session->update(['is_closed' => true]);

    expect(app(SeatStatus::class)->forSession($this->session)->pluck('status')->unique()->all())
        ->toBe([SeatStatus::BLOCKED]);
});

test('halaman pilih sesi dan pilih kursi bisa dibuka tanpa login', function () {
    $this->get(route('site.reservations.create'))->assertOk()->assertSee('Choose your visit');

    $this->get(route('site.reservations.seats', $this->session))
        ->assertOk()
        ->assertSee('Take a seat')
        ->assertSee('B1');
});

test('tamu menahan kursi selama 10 menit dengan kode OI-MMDD-NN', function () {
    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['B1', 'B2']])
        ->assertRedirect();

    $reservation = Reservation::sole();

    expect($reservation->code)->toMatch('/^OI-'.$this->session->date->format('md').'-\d{2}$/')
        ->and($reservation->status)->toBe(Reservation::STATUS_HOLD)
        ->and($reservation->guest_count)->toBe(2)
        ->and($reservation->total_amount)->toBe(250000)
        ->and($reservation->dp_amount)->toBe(125000)
        ->and($reservation->hold_expires_at->between(now()->addMinutes(9), now()->addMinutes(10)))->toBeTrue()
        ->and($reservation->seatCodes())->toBe('B1, B2');

    $this->assertSame([$reservation->code], session(ReservationAccess::SESSION_KEY));
});

test('kursi yang sudah ditahan orang lain ditolak saat submit', function () {
    reservationOn($this->session, ['B2']);

    $this->from(route('site.reservations.seats', $this->session))
        ->post(route('site.reservations.hold', $this->session), ['seats' => ['B2']])
        ->assertRedirect(route('site.reservations.seats', $this->session))
        ->assertSessionHasErrors(['seats' => 'Kursi baru saja diambil tamu lain. Pilih kursi lain.']);

    expect(Reservation::count())->toBe(1);
});

test('kursi meja dan lebih dari 3 kursi ditolak untuk Omakase', function () {
    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['T1']])
        ->assertSessionHasErrors('seats.0');

    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['B1', 'B2', 'B3', 'B1']])
        ->assertSessionHasErrors('seats');

    expect(Reservation::count())->toBe(0);
});

test('data tamu disimpan dengan nomor WhatsApp format 628 dan aturan rumah wajib dicentang', function () {
    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['B1']]);
    $reservation = Reservation::sole();

    $this->put(route('site.reservations.guest.update', $reservation), ['name' => 'Sari', 'phone' => '0812 3456 7890'])
        ->assertSessionHasErrors('agree_rules');

    $this->put(route('site.reservations.guest.update', $reservation), ['name' => 'Sari', 'phone' => '12345', 'agree_rules' => '1'])
        ->assertSessionHasErrors('phone');

    $this->put(route('site.reservations.guest.update', $reservation), [
        'name' => 'Sari',
        'phone' => '+62 812-3456-7890',
        'agree_rules' => '1',
    ])->assertRedirect(route('site.reservations.payment', $reservation));

    expect($reservation->fresh()->guest->phone)->toBe('6281234567890')
        ->and($reservation->fresh()->agreed_rules_at)->not->toBeNull();
});

test('tamu yang sama (nomor sama) tidak tercatat dua kali', function () {
    $guest = Guest::factory()->create(['phone' => '6281234567890']);

    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['B1']]);
    $reservation = Reservation::sole();

    $this->put(route('site.reservations.guest.update', $reservation), ['name' => 'Nama Lain', 'phone' => '081234567890', 'agree_rules' => '1']);

    expect(Guest::count())->toBe(1)
        ->and($reservation->fresh()->guest_id)->toBe($guest->id)
        ->and($guest->fresh()->name)->toBe($guest->name);
});

test('bayar simulasi berhasil mengonfirmasi reservasi, gagal tetap hold', function () {
    $reservation = reservationOn($this->session, ['B1']);
    $this->withSession([ReservationAccess::SESSION_KEY => [$reservation->code]]);

    $this->post(route('site.reservations.pay', $reservation), ['result' => 'failed'])->assertSessionHasErrors('result');
    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_HOLD);

    $this->post(route('site.reservations.pay', $reservation), ['result' => 'success'])
        ->assertRedirect(route('site.reservations.show', $reservation));

    $reservation->refresh();
    expect($reservation->status)->toBe(Reservation::STATUS_CONFIRMED)
        ->and($reservation->payment_status)->toBe('unpaid')
        ->and($reservation->payments()->where('status', 'success')->sum('amount'))->toBe($reservation->dp_amount);

    $this->get(route('site.reservations.show', $reservation))->assertOk()->assertSee($reservation->code)->assertSee('Your seat is confirmed.');
});

test('hold yang sudah lewat 10 menit tidak bisa dibayar dan menjadi expired', function () {
    $reservation = reservationOn($this->session, ['B1'], ['hold_expires_at' => now()->subSecond()]);
    $this->withSession([ReservationAccess::SESSION_KEY => [$reservation->code]]);

    $this->post(route('site.reservations.pay', $reservation), ['result' => 'success'])
        ->assertRedirect(route('site.reservations.seats', $this->session))
        ->assertSessionHasErrors('seats');

    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_EXPIRED);
});

test('reservasi orang lain tidak bisa dibuka atau dibayar', function () {
    $reservation = reservationOn($this->session, ['B1']);

    $this->get(route('site.reservations.guest', $reservation))->assertForbidden();
    $this->post(route('site.reservations.pay', $reservation), ['result' => 'success'])->assertForbidden();
    $this->get(route('site.reservations.show', $reservation))->assertForbidden();
});

test('member yang login memakai data tamunya sendiri', function () {
    $member = User::factory()->create();
    $guest = Guest::factory()->create(['user_id' => $member->id, 'name' => $member->name]);

    $this->actingAs($member)->post(route('site.reservations.hold', $this->session), ['seats' => ['B3']]);
    $reservation = Reservation::sole();

    $this->actingAs($member)->get(route('site.reservations.guest', $reservation))->assertOk()->assertSee($member->name);

    $this->actingAs($member)->put(route('site.reservations.guest.update', $reservation), [
        'name' => $member->name,
        'phone' => '0'.substr($guest->phone, 2),
        'agree_rules' => '1',
    ])->assertRedirect(route('site.reservations.payment', $reservation));

    expect($reservation->fresh()->guest_id)->toBe($guest->id);
});

test('API kursi Omakase publik tanpa nama tamu dan kode reservasi', function () {
    $reservation = reservationOn($this->session, ['B1']);

    $this->getJson(route('api.seats.omakase', $this->session))
        ->assertOk()
        ->assertJsonPath('data.0.code', 'B1')
        ->assertJsonPath('data.0.status', SeatStatus::HELD)
        ->assertJsonPath('data.1.status', SeatStatus::AVAILABLE)
        ->assertJsonStructure(['data' => [['code', 'zone', 'status', 'held_until']], 'server_time'])
        ->assertDontSee($reservation->code);

    $this->getJson('/api/omakase-sessions/999999/seats')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Data tidak ditemukan.']);
});

test('kapasitas sesi membatasi jumlah kursi yang bisa dipesan', function () {
    $this->session->update(['capacity' => 2]);

    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['B1', 'B2', 'B3']])->assertSessionHasErrors('seats');
    expect(Reservation::count())->toBe(0);

    $this->post(route('site.reservations.hold', $this->session), ['seats' => ['B1']])->assertSessionHasNoErrors();

    expect(app(SeatStatus::class)->forSession($this->session)->pluck('status', 'code')->all())
        ->toBe(['B1' => SeatStatus::HELD, 'B2' => SeatStatus::AVAILABLE, 'B3' => SeatStatus::BLOCKED]);
});
