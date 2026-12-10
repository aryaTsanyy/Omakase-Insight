<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;

/*
| Tambah reservasi oleh admin (Arya, feat/admin-dashboard): walk-in atau telepon, Omakase atau Daily café,
| langsung terkonfirmasi, kursi dicek ulang supaya tidak bentrok dengan wizard tamu.
| Jam buka dari CafeHourSeeder: Senin–Jumat 08:00–19:00.
*/

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo('2026-12-12 10:20:00'); // Sabtu, sesi 10:00 sedang berjalan

    $this->session = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00', 'duration_minutes' => 75]);
    $this->admin = User::factory()->admin()->create();
    $this->guestData = ['name' => 'Dika Pratama', 'phone' => '0812 3456 7890', 'email' => null, 'notes' => 'Telepon jam 9'];
});

test('hanya admin yang sudah memasukkan PIN bisa menambah reservasi', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.reservations.create'))->assertForbidden();
    $this->actingAs($this->admin)->post(route('admin.reservations.store'))->assertRedirect(route('admin.pin.create'));
});

test('form tambah reservasi menampilkan sesi yang sedang berjalan untuk walk-in', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->get(route('admin.reservations.create'))
        ->assertOk()
        ->assertSee('Tambah reservasi')
        ->assertViewHas('sessions', fn ($sessions): bool => $sessions->pluck('id')->all() === [$this->session->id]);
});

test('walk-in Omakase lunas tersimpan terkonfirmasi, hadir, dan tercatat pembayarannya', function () {
    $this->actingAsAdminWithPin($this->admin)
        ->post(route('admin.reservations.store'), $this->guestData + [
            'service_type' => Reservation::SERVICE_OMAKASE,
            'omakase_session_id' => $this->session->id,
            'seats' => ['B1', 'B2'],
            'payment' => 'paid',
            'walk_in' => '1',
        ])
        ->assertSessionHasNoErrors();

    $reservation = Reservation::with('seats', 'guest', 'payments')->sole();

    expect($reservation)
        ->status->toBe(Reservation::STATUS_CONFIRMED)
        ->payment_status->toBe('paid')
        ->total_amount->toBe(250000)
        ->attendance->toBe('present')
        ->checked_in_at->not->toBeNull()
        ->and($reservation->seatCodes())->toBe('B1, B2')
        ->and($reservation->guest->phone)->toBe('6281234567890')
        ->and($reservation->payments->sole())->type->toBe('settlement')->method->toBe('on_site')->amount->toBe(250000);
});

test('reservasi Daily café lewat telepon tersimpan bayar di tempat tanpa pembayaran', function () {
    $this->travelTo('2026-12-10 09:00:00'); // Kamis

    $this->actingAsAdminWithPin($this->admin)
        ->post(route('admin.reservations.store'), $this->guestData + [
            'service_type' => Reservation::SERVICE_DAILY_CAFE,
            'date' => '2026-12-11',
            'start' => '13:00',
            'hours' => 2,
            'seats' => ['T1', 'T3'],
        ])
        ->assertRedirect();

    expect(Reservation::sole())
        ->service_type->toBe(Reservation::SERVICE_DAILY_CAFE)
        ->status->toBe(Reservation::STATUS_CONFIRMED)
        ->payment_status->toBe('pay_at_venue')
        ->end_time->toBe('15:00:00')
        ->attendance->toBe('pending')
        ->and(Reservation::sole()->payments()->count())->toBe(0);
});

test('kursi yang sudah terisi tidak bisa dipesan admin', function () {
    $taken = Reservation::factory()->omakase($this->session)->create(['status' => Reservation::STATUS_CONFIRMED, 'hold_expires_at' => null]);
    $taken->seats()->attach(Seat::where('code', 'B2')->value('id'));

    $this->actingAsAdminWithPin($this->admin)
        ->from(route('admin.reservations.create'))
        ->post(route('admin.reservations.store'), $this->guestData + [
            'service_type' => Reservation::SERVICE_OMAKASE,
            'omakase_session_id' => $this->session->id,
            'seats' => ['B2', 'B3'],
            'payment' => 'dp',
        ])
        ->assertRedirect(route('admin.reservations.create'))
        ->assertSessionHasErrors(['seats' => 'Kursi B2 sudah terisi. Pilih kursi lain.']);

    expect(Reservation::count())->toBe(1);
});

test('sesi selesai, jam café lewat, dan walk-in bukan hari ini ditolak', function (array $input, string $field) {
    OmakaseSession::factory()->create(['id' => 99, 'date' => '2026-12-12', 'start_time' => '08:00:00', 'duration_minutes' => 75]);
    OmakaseSession::factory()->create(['id' => 98, 'date' => '2026-12-13', 'start_time' => '10:00:00']);
    $this->travelTo('2026-12-11 10:20:00'); // Jumat; untuk sesi 99 waktu dimajukan di bawah

    if (($input['omakase_session_id'] ?? null) === 99) {
        $this->travelTo('2026-12-12 10:20:00');
    }

    $this->actingAsAdminWithPin($this->admin)
        ->post(route('admin.reservations.store'), $this->guestData + $input)
        ->assertSessionHasErrors($field);

    expect(Reservation::count())->toBe(0);
})->with([
    'sesi sudah selesai' => [['service_type' => 'omakase', 'omakase_session_id' => 99, 'seats' => ['B1'], 'payment' => 'paid'], 'omakase_session_id'],
    'jam café sudah lewat' => [['service_type' => 'daily_cafe', 'date' => '2026-12-11', 'start' => '09:30', 'hours' => 1, 'seats' => ['T1']], 'start'],
    'walk-in untuk besok' => [['service_type' => 'omakase', 'omakase_session_id' => 98, 'seats' => ['B1'], 'payment' => 'paid', 'walk_in' => '1'], 'walk_in'],
]);

test('nomor yang sudah ada memakai data tamu yang sama', function () {
    $guest = Guest::factory()->create(['name' => 'Dika Lama', 'phone' => '6281234567890']);

    $this->actingAsAdminWithPin($this->admin)
        ->post(route('admin.reservations.store'), $this->guestData + [
            'service_type' => Reservation::SERVICE_OMAKASE,
            'omakase_session_id' => $this->session->id,
            'seats' => ['B3'],
            'payment' => 'dp',
        ])
        ->assertSessionHasNoErrors();

    expect(Reservation::sole())->guest_id->toBe($guest->id)->payment_status->toBe('unpaid')
        ->and(Reservation::sole()->payments->sole())->type->toBe('dp')->amount->toBe(62500);
});
