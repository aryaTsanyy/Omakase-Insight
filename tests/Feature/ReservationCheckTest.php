<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Services\SeatStatus;
use Database\Seeders\SeatSeeder;

/*
| Cek Reservasi + pembatalan oleh tamu (Arya, feat/cek-reservasi): kode + nomor WhatsApp, akses lewat ReservationAccess,
| batas percobaan per IP, batal paling lambat 1 jam sebelum sesi.
*/

beforeEach(function () {
    $this->seed(SeatSeeder::class);
    $this->travelTo('2026-12-10 08:00:00');

    $this->session = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00']);
});

/**
 * A confirmed Omakase reservation on B1 + B2 whose DP (Rp 125.000) was paid, for the guest with WhatsApp 6281234567890.
 */
function paidReservation(OmakaseSession $session): Reservation
{
    $guest = Guest::factory()->create(['name' => 'Alif Gibran', 'phone' => '6281234567890']);

    $reservation = Reservation::factory()->omakase($session)->create([
        'guest_id' => $guest->id,
        'status' => Reservation::STATUS_CONFIRMED,
        'hold_expires_at' => null,
        'total_amount' => 250000,
        'dp_amount' => 125000,
    ]);
    $reservation->seats()->attach(Seat::whereIn('code', ['B1', 'B2'])->pluck('id'));
    $reservation->payments()->create(['type' => 'dp', 'method' => 'qris_simulated', 'amount' => 125000, 'status' => 'success', 'paid_at' => now()]);

    return $reservation;
}

test('kode dan nomor WhatsApp yang cocok membuka hasil dan Session Pass di browser lain', function () {
    $reservation = paidReservation($this->session);

    $this->get(route('site.reservations.show', $reservation))->assertForbidden();

    $this->post(route('site.reservations.check.store'), ['code' => '#'.strtolower($reservation->code), 'phone' => '0812 3456 7890'])
        ->assertRedirect(route('site.reservations.manage', $reservation));

    $this->get(route('site.reservations.manage', $reservation))
        ->assertOk()
        ->assertSeeInOrder(['Terkonfirmasi', 'Alif Gibran', '#'.$reservation->code, 'Brewer Bar B1, B2', 'Rp 125.000', 'Batalkan reservasi']);

    $this->get(route('site.reservations.show', $reservation))->assertOk();
});

test('nomor WhatsApp yang salah tidak membuka reservasi', function () {
    $reservation = paidReservation($this->session);

    $this->from(route('site.reservations.check'))
        ->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081299998888'])
        ->assertRedirect(route('site.reservations.check'))
        ->assertSessionHasErrors(['lookup' => 'Reservasi tidak ditemukan. Periksa kode dan nomor WhatsApp, lalu coba lagi.']);

    $this->get(route('site.reservations.manage', $reservation))->assertForbidden();
});

test('hold yang kedaluwarsa tidak ditemukan lewat Cek Reservasi', function () {
    $guest = Guest::factory()->create(['phone' => '6281234567890']);
    $reservation = Reservation::factory()->omakase($this->session)->expiredHold()->create(['guest_id' => $guest->id]);

    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890'])
        ->assertSessionHasErrors('lookup');
});

test('kode dan nomor wajib diisi dengan format yang benar', function () {
    $this->post(route('site.reservations.check.store'), [])
        ->assertSessionHasErrors(['code' => 'Kode reservasi wajib diisi.', 'phone' => 'Nomor WhatsApp wajib diisi.']);

    $this->post(route('site.reservations.check.store'), ['code' => 'OI-2026-1128', 'phone' => '12345'])
        ->assertSessionHasErrors([
            'code' => 'Kode reservasi berformat OI-MMDD-NN, contoh OI-1128-07.',
            'phone' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
        ]);
});

test('setelah 5 percobaan gagal per menit, pasangan yang benar pun ditolak sampai jedanya habis', function () {
    $reservation = paidReservation($this->session);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('site.reservations.check.store'), ['code' => 'OI-1212-00', 'phone' => '081299998888']);
    }

    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890'])
        ->assertSessionHasErrors(['lookup' => 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.']);

    $this->travel(61)->seconds();

    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890'])
        ->assertRedirect(route('site.reservations.manage', $reservation));
});

test('tamu membatalkan lebih dari 1 jam sebelum sesi dan kursinya langsung lepas', function () {
    $reservation = paidReservation($this->session);
    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890']);

    $this->post(route('site.reservations.cancel', $reservation), ['confirm' => '1'])
        ->assertRedirect(route('site.reservations.manage', $reservation));

    $reservation->refresh();
    expect($reservation->status)->toBe(Reservation::STATUS_CANCELLED)
        ->and($reservation->cancelled_by)->toBe('guest')
        ->and($reservation->cancelled_at->equalTo(now()))->toBeTrue();

    expect(app(SeatStatus::class)->forSession($this->session)->pluck('status', 'code')->only(['B1', 'B2'])->unique()->values()->all())
        ->toBe([SeatStatus::AVAILABLE]);

    $this->get(route('site.reservations.manage', $reservation))
        ->assertOk()
        ->assertSee('Kursimu sudah dilepas.')
        ->assertSee('pengembalian DP Rp 125.000');
});

test('pembatalan ditolak kurang dari 1 jam sebelum sesi', function () {
    $reservation = paidReservation($this->session);
    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890']);

    $this->travelTo('2026-12-12 09:00:00');

    $this->get(route('site.reservations.manage', $reservation))
        ->assertOk()
        ->assertDontSee('Ya, batalkan')
        ->assertSee('Pembatalan ditutup 1 jam sebelum sesi.');

    $this->from(route('site.reservations.manage', $reservation))
        ->post(route('site.reservations.cancel', $reservation), ['confirm' => '1'])
        ->assertSessionHasErrors(['cancel' => 'Pembatalan ditutup 1 jam sebelum sesi (batasnya pukul 09:00 WIB). Hubungi kami lewat WhatsApp.']);

    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_CONFIRMED);
});

test('tamu yang sudah check-in tidak bisa membatalkan', function () {
    $reservation = paidReservation($this->session);
    $reservation->setAttendance('present');
    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890']);

    $this->post(route('site.reservations.cancel', $reservation), ['confirm' => '1'])
        ->assertSessionHasErrors(['cancel' => 'Kamu sudah check-in, reservasi tidak bisa dibatalkan.']);

    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_CONFIRMED);
});

test('pembatalan tanpa lolos Cek Reservasi ditolak', function () {
    $reservation = paidReservation($this->session);

    $this->post(route('site.reservations.cancel', $reservation), ['confirm' => '1'])->assertForbidden();

    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_CONFIRMED);
});
