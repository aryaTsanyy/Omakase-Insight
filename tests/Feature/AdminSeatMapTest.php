<?php

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use App\Services\SeatStatus;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;

beforeEach(function () {
    $this->seed(SeatSeeder::class);

    $this->session = OmakaseSession::factory()->create([
        'date' => today()->next('Saturday')->toDateString(),
        'start_time' => '10:00:00',
    ]);
});

test('status kursi admin hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->getJson(route('admin.seats.status'))->assertUnauthorized();
    $this->actingAs(User::factory()->create())->getJson(route('admin.seats.status'))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.seats.status'))->assertRedirect(route('admin.pin.create'));
});

test('status kursi admin berisi 8 kursi dengan nama depan tamu dan status bayar', function () {
    $nadia = Guest::factory()->create(['name' => 'Nadia Putri']);
    $paid = Reservation::factory()->omakase($this->session)->create([
        'guest_id' => $nadia->id,
        'status' => Reservation::STATUS_CONFIRMED,
        'payment_status' => 'paid',
    ]);
    $paid->seats()->attach(Seat::where('code', 'B2')->value('id'));

    $hold = Reservation::factory()->omakase($this->session)->create(['guest_id' => null]);
    $hold->seats()->attach(Seat::where('code', 'B1')->value('id'));

    $response = $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->getJson(route('admin.seats.status'))
        ->assertOk()
        ->assertJsonPath('session.id', $this->session->id)
        ->assertJsonCount(8, 'data');

    $seats = collect($response->json('data'))->keyBy('code');

    expect($seats['B2'])->toMatchArray(['status' => SeatStatus::BOOKED, 'label' => 'Nadia · Lunas', 'tone' => 'success', 'reservation_code' => $paid->code])
        ->and($seats['B1'])->toMatchArray(['status' => SeatStatus::HELD, 'label' => 'Ditahan', 'tone' => 'dark'])
        ->and($seats['B3'])->toMatchArray(['status' => SeatStatus::AVAILABLE, 'label' => null, 'tone' => null]);
});

test('tanpa sesi Omakase terjadwal hanya kursi meja bersama yang dikirim', function () {
    $this->session->update(['is_closed' => true]);

    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->getJson(route('admin.seats.status'))
        ->assertOk()
        ->assertJsonPath('session', null)
        ->assertJsonCount(5, 'data');
});

test('dashboard admin menampilkan Room Map 3D baca-saja', function () {
    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Room Map')
        ->assertSee('data-room-map', false)
        ->assertSee('data-mode="readonly"', false)
        ->assertSee(route('admin.seats.status'), false);
});

test('langkah pilih kursi memakai Room Map 3D dengan tombol kursi cadangan', function () {
    $this->get(route('site.reservations.seats', $this->session))
        ->assertOk()
        ->assertSee('data-mode="select"', false)
        ->assertSee(route('api.seats.omakase', $this->session), false)
        ->assertSee('data-room-map-seat="B1"', false);
});

test('status kursi admin membawa label per mode dashboard: pembayaran, check-in, dan sesi', function () {
    $nadia = Guest::factory()->create(['name' => 'Nadia Putri']);
    $unpaid = Reservation::factory()->omakase($this->session)->create([
        'guest_id' => $nadia->id,
        'status' => Reservation::STATUS_CONFIRMED,
        'hold_expires_at' => null,
        'payment_status' => 'unpaid',
        'total_amount' => 125000,
        'dp_amount' => 62500,
    ]);
    $unpaid->seats()->attach(Seat::where('code', 'B1')->value('id'));

    $now = now();
    $cafe = Reservation::factory()->present()->create([
        'guest_id' => Guest::factory()->create(['name' => 'Rara Anggraini'])->id,
        'date' => $now->toDateString(),
        'start_time' => $now->copy()->subMinutes(10)->format('H:i:s'),
        'end_time' => $now->copy()->addHour()->format('H:i:s'),
        'checked_in_at' => $now->copy()->setTime(11, 47),
    ]);
    $cafe->seats()->attach(Seat::where('code', 'T2')->value('id'));

    $seats = collect($this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->getJson(route('admin.seats.status'))
        ->assertOk()
        ->json('data'))->keyBy('code');

    expect($seats['B1']['modes'])->toBe([
        'reservasi' => ['label' => 'Nadia · Belum lunas', 'tone' => 'danger'],
        'pembayaran' => ['label' => 'Rp 62.500 · Sisa', 'tone' => 'danger'],
        'checkin' => ['label' => 'Nadia · Belum hadir', 'tone' => 'danger'],
        'sesi' => ['label' => 'Nadia · 10:00', 'tone' => 'danger'],
    ])
        ->and($seats['T2']['modes']['pembayaran'])->toBe(['label' => 'Bayar di tempat', 'tone' => 'dark'])
        ->and($seats['T2']['modes']['checkin'])->toBe(['label' => 'Rara · Hadir 11:47', 'tone' => 'success'])
        ->and($seats['B3']['modes'])->toBeNull();
});

test('meja kosong di dashboard tersedia selama café buka', function () {
    $this->travelTo(today()->next('Tuesday')->setTime(12, 7, 33)->addMilliseconds(482));
    $this->seed(CafeHourSeeder::class);

    $seats = collect($this->actingAsAdminWithPin()->getJson(route('admin.seats.status'))->json('data'))->where('zone', Seat::ZONE_TABLE);

    expect($seats->pluck('status')->unique()->all())->toBe([SeatStatus::AVAILABLE]);
});
