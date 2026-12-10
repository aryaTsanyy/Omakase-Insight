<?php

use App\Models\CafeHourOverride;
use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use App\Services\ReservationAccess;
use App\Services\SeatStatus;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;

/*
| Wizard reservasi Daily café (Arya, feat/daily-cafe): hari + jam mulai + durasi 1–4 jam dalam jam buka, kursi T1–T5,
| data tamu, langsung confirmed tanpa hold dan tanpa bayar, lalu Session Pass, Cek Reservasi dan pembatalan.
| Jam buka dari CafeHourSeeder: Senin–Jumat 08:00–19:00, Sabtu–Minggu 17:00–20:00.
*/

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo('2026-12-10 08:00:00'); // Kamis

    $this->visit = ['date' => '2026-12-11', 'start' => '13:00', 'hours' => 3]; // Jumat 13:00–16:00
    $this->guestData = ['name' => 'Alif Gibran', 'phone' => '0812 3456 7890', 'agree_rules' => '1'];
});

/**
 * A confirmed Daily café reservation on 2026-12-11 occupying the given table seats.
 *
 * @param  list<string>  $codes
 */
function cafeReservation(string $start, string $end, array $codes, array $attributes = []): Reservation
{
    $reservation = Reservation::factory()->create([
        'date' => '2026-12-11',
        'start_time' => $start,
        'end_time' => $end,
        'guest_count' => count($codes),
        ...$attributes,
    ]);
    $reservation->seats()->attach(Seat::whereIn('code', $codes)->pluck('id'));

    return $reservation;
}

test('langkah 01 hanya menawarkan jam mulai di dalam jam buka dan tidak menampilkan hari tutup', function () {
    CafeHourOverride::factory()->create(['date' => '2026-12-14', 'open_time' => null, 'close_time' => null, 'is_closed' => true]);

    $this->get(route('site.reservations.cafe', ['date' => '2026-12-12']))
        ->assertOk()
        ->assertSee('Senin–Jumat 08:00–19:00 · Sabtu–Minggu 17:00–20:00')
        ->assertViewHas('cafe.openDates', fn ($dates) => $dates->contains('2026-12-11') && ! $dates->contains('2026-12-14') && ! $dates->contains('2026-12-09'))
        ->assertViewHas('cafe.selectedDate', '2026-12-12')
        ->assertViewHas('cafe.startTimesByDate.2026-12-12', [
            ['time' => '17:00', 'maxHours' => 3],
            ['time' => '17:30', 'maxHours' => 2],
            ['time' => '18:00', 'maxHours' => 2],
            ['time' => '18:30', 'maxHours' => 1],
            ['time' => '19:00', 'maxHours' => 1],
        ]);
});

test('langkah 01 Omakase dan Daily café satu halaman: kedua panel ikut, query hanya untuk panel yang aktif', function () {
    OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00']);
    OmakaseSession::factory()->create(['date' => '2026-12-19', 'start_time' => '12:30:00']);

    $this->get(route('site.reservations.create', ['date' => '2026-12-19']))
        ->assertOk()
        ->assertViewIs('site.reservations.create')
        ->assertViewHas('type', 'omakase')
        ->assertViewHas('omakase.selectedDate', '2026-12-19')
        ->assertViewHas('omakase.batchesByDate', fn (array $batches) => array_keys($batches) === ['2026-12-12', '2026-12-19'])
        ->assertViewHas('cafe.selectedDate', '2026-12-10')
        ->assertSee('Daily café');

    $this->get(route('site.reservations.cafe', ['date' => '2026-12-19']))
        ->assertOk()
        ->assertViewIs('site.reservations.create')
        ->assertViewHas('type', 'cafe')
        ->assertViewHas('cafe.selectedDate', '2026-12-19')
        ->assertViewHas('omakase.selectedDate', '2026-12-12')
        ->assertSee('Omakase session');
});

test('tamu memesan Daily café: langsung terkonfirmasi, bayar di tempat, tanpa hold dan tanpa payment', function () {
    $this->get(route('site.reservations.cafe.seats', $this->visit))->assertOk()->assertSee('Take a seat');
    $this->get(route('site.reservations.cafe.guest', [...$this->visit, 'seats' => ['T3', 'T2']]))->assertOk()->assertSee('T2, T3');

    $response = $this->post(route('site.reservations.cafe.store'), [...$this->visit, 'seats' => ['T3', 'T2'], ...$this->guestData]);

    $reservation = Reservation::sole();
    $response->assertRedirect(route('site.reservations.show', $reservation));

    expect($reservation->code)->toMatch('/^OI-1211-\d{2}$/')
        ->and($reservation->service_type)->toBe(Reservation::SERVICE_DAILY_CAFE)
        ->and($reservation->status)->toBe(Reservation::STATUS_CONFIRMED)
        ->and($reservation->payment_status)->toBe('pay_at_venue')
        ->and($reservation->hold_expires_at)->toBeNull()
        ->and($reservation->start_time)->toBe('13:00:00')
        ->and($reservation->end_time)->toBe('16:00:00')
        ->and($reservation->duration_hours)->toBe(3)
        ->and($reservation->guest_count)->toBe(2)
        ->and($reservation->total_amount)->toBe(0)
        ->and($reservation->seatCodes())->toBe('T2, T3')
        ->and($reservation->guest->phone)->toBe('6281234567890')
        ->and($reservation->payments()->count())->toBe(0);

    expect(session(ReservationAccess::SESSION_KEY))->toBe([$reservation->code]);

    $this->get(route('site.reservations.show', $reservation))
        ->assertOk()
        ->assertSeeInOrder(['Your seat is confirmed.', 'Alif Gibran', '13:00 – 16:00 WIB', 'Sharing table T2, T3', '3 jam', 'Di tempat']);
});

test('kursi yang terisi di jam yang bertumpuk ditolak, jam yang bersambung boleh', function () {
    cafeReservation('14:00:00', '15:00:00', ['T2']);

    $this->post(route('site.reservations.cafe.store'), [...$this->visit, 'seats' => ['T2'], ...$this->guestData])
        ->assertRedirect(route('site.reservations.cafe.seats', $this->visit))
        ->assertSessionHasErrors(['seats' => 'Kursi baru saja dipesan tamu lain untuk jam itu. Pilih kursi lain.']);

    expect(Reservation::count())->toBe(1);

    $this->post(route('site.reservations.cafe.store'), [...$this->visit, 'start' => '15:00', 'hours' => 2, 'seats' => ['T2'], ...$this->guestData])
        ->assertRedirect();

    expect(Reservation::count())->toBe(2);
});

test('reservasi café yang dibatalkan tidak lagi mengisi kursi', function () {
    cafeReservation('13:00:00', '15:00:00', ['T1'], ['status' => Reservation::STATUS_CANCELLED]);

    $this->post(route('site.reservations.cafe.store'), [...$this->visit, 'seats' => ['T1'], ...$this->guestData])->assertRedirect();

    expect(Reservation::where('status', Reservation::STATUS_CONFIRMED)->count())->toBe(1);
});

test('langkah data diri menolak kursi yang sudah terisi dan kembali ke peta kursi', function () {
    cafeReservation('12:00:00', '14:00:00', ['T4']);

    $this->get(route('site.reservations.cafe.guest', [...$this->visit, 'seats' => ['T4']]))
        ->assertRedirect(route('site.reservations.cafe.seats', $this->visit))
        ->assertSessionHasErrors(['seats' => 'Kursi T4 sudah terisi di jam itu. Pilih kursi lain.']);
});

test('kunjungan di luar jam buka, sudah lewat, atau lebih dari 4 jam ditolak', function (array $visit, string $field, string $message) {
    $this->get(route('site.reservations.cafe.seats', [...$this->visit, ...$visit]))
        ->assertRedirect()
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'sabtu sebelum buka' => [['date' => '2026-12-12', 'start' => '13:00', 'hours' => 1], 'start', 'Café tutup di sebagian jam itu. Pilih jam mulai atau durasi lain di dalam jam buka.'],
    'melewati jam tutup' => [['start' => '17:00', 'hours' => 3], 'start', 'Café tutup di sebagian jam itu. Pilih jam mulai atau durasi lain di dalam jam buka.'],
    'jam mulai lewat' => [['date' => '2026-12-10', 'start' => '07:30', 'hours' => 1], 'start', 'Jam mulai ini sudah lewat. Pilih jam lain.'],
    'durasi 5 jam' => [['hours' => 5], 'hours', 'Durasi Daily café 1 sampai 4 jam.'],
    'bukan kelipatan 30 menit' => [['start' => '13:15'], 'start', 'Jam mulai harus kelipatan 30 menit, mis. 13:00 atau 13:30.'],
]);

test('kursi bar dan data tamu yang kosong ditolak saat konfirmasi', function () {
    $this->post(route('site.reservations.cafe.store'), [...$this->visit, 'seats' => ['B1']])
        ->assertSessionHasErrors([
            'seats.0' => 'Daily café hanya memakai meja bersama T1–T5.',
            'name' => 'Nama lengkap wajib diisi.',
            'agree_rules' => 'Centang dulu aturan rumah untuk melanjutkan.',
        ]);

    expect(Reservation::count())->toBe(0);
});

test('member yang login memakai data tamunya sendiri', function () {
    $member = User::factory()->create();
    $guest = Guest::factory()->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->post(route('site.reservations.cafe.store'), [...$this->visit, 'seats' => ['T5'], ...$this->guestData, 'phone' => '0'.substr($guest->phone, 2)])
        ->assertRedirect();

    expect(Reservation::sole()->guest_id)->toBe($guest->id)
        ->and(Guest::count())->toBe(1);
});

test('API kursi café publik: status untuk seluruh jam kunjungan, tanpa kode reservasi', function () {
    $reservation = cafeReservation('15:00:00', '17:00:00', ['T1']);

    $this->getJson(route('api.seats.cafe', $this->visit))
        ->assertOk()
        ->assertJsonPath('data.0.code', 'T1')
        ->assertJsonPath('data.0.status', SeatStatus::BOOKED)
        ->assertJsonPath('data.0.held_until', null)
        ->assertJsonPath('data.1.status', SeatStatus::AVAILABLE)
        ->assertJsonPath('visit.end_time', '16:00')
        ->assertJsonCount(5, 'data')
        ->assertDontSee($reservation->code);

    $this->getJson(route('api.seats.cafe', ['date' => '2026-12-12', 'start' => '13:00', 'hours' => 1]))
        ->assertOk()
        ->assertJsonPath('visit.is_open', false)
        ->assertJsonPath('data.0.status', SeatStatus::BLOCKED);

    $this->getJson(route('api.seats.cafe', [...$this->visit, 'hours' => 6]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['hours' => 'Durasi Daily café 1 sampai 4 jam.']);
});

test('reservasi café bisa dicek dan dibatalkan sampai 1 jam sebelum jam mulai', function () {
    $this->post(route('site.reservations.cafe.store'), [...$this->visit, 'seats' => ['T2'], ...$this->guestData]);
    $reservation = Reservation::sole();
    $this->flushSession();

    $this->post(route('site.reservations.check.store'), ['code' => $reservation->code, 'phone' => '081234567890'])
        ->assertRedirect(route('site.reservations.manage', $reservation));

    $this->get(route('site.reservations.manage', $reservation))->assertOk()->assertSee('13:00 – 16:00 WIB');

    $this->travelTo('2026-12-11 12:01:00');
    $this->post(route('site.reservations.cancel', $reservation), ['confirm' => '1'])
        ->assertSessionHasErrors(['cancel' => 'Pembatalan ditutup 1 jam sebelum sesi (batasnya pukul 12:00 WIB). Hubungi kami lewat WhatsApp.']);
    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_CONFIRMED);

    $this->travelTo('2026-12-11 11:59:00');
    $this->post(route('site.reservations.cancel', $reservation), ['confirm' => '1'])->assertRedirect(route('site.reservations.manage', $reservation));
    expect($reservation->fresh()->status)->toBe(Reservation::STATUS_CANCELLED);
});
