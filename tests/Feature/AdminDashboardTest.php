<?php

use App\Models\CafeHourOverride;
use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\User;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

/*
| Dashboard admin lengkap (Arya, feat/admin-dashboard): ringkasan hari ini, reservasi terdekat, aktivitas, dari database.
*/

beforeEach(function () {
    $this->seed(SeatSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-12 09:00')); // Sabtu

    $this->session = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00', 'capacity' => 3]);
    $this->seat = fn (string $code): int => Seat::where('code', $code)->value('id');

    $this->nadia = Reservation::factory()->omakase($this->session)->create([
        'guest_id' => Guest::factory()->create(['name' => 'Nadia Putri'])->id,
        'status' => Reservation::STATUS_CONFIRMED,
        'hold_expires_at' => null,
        'total_amount' => 250000,
        'dp_amount' => 125000,
    ]);
    $this->nadia->seats()->attach([($this->seat)('B1'), ($this->seat)('B2')]);
    Payment::factory()->create(['reservation_id' => $this->nadia->id, 'amount' => 125000, 'paid_at' => now()->subHour()]);

    $this->bima = Reservation::factory()->omakase($this->session)->present()->create([
        'guest_id' => Guest::factory()->create(['name' => 'Bima Saputra'])->id,
        'payment_status' => 'paid',
        'hold_expires_at' => null,
    ]);
    $this->bima->seats()->attach(($this->seat)('B3'));

    $this->cancelled = Reservation::factory()->create([
        'guest_id' => Guest::factory()->create(['name' => 'Rara Batal'])->id,
        'date' => '2026-12-12',
        'start_time' => '13:00:00',
        'end_time' => '14:00:00',
        'status' => Reservation::STATUS_CANCELLED,
        'cancelled_at' => now()->subMinutes(10),
        'cancelled_by' => 'guest',
    ]);
});

test('dashboard admin hanya untuk admin yang sudah memasukkan PIN', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
});

test('ringkasan hari ini dihitung dari reservasi terkonfirmasi hari ini', function () {
    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('summary', fn (array $today): bool => $today['reservations'] === 2
            && $today['dp'] === 187500
            && $today['remaining'] === 125000
            && $today['potential'] === 375000
            && $today['seats_taken'] === 3
            && $today['seats_capacity'] === 3
            && $today['present'] === 1)
        ->assertViewHas('unpaid', ['count' => 1, 'amount' => 125000])
        ->assertSeeInOrder(['Rp 187.500', 'Rp 125.000', 'Rp 375.000', '3 dari 3', '1 dari 2']);
});

test('reservasi terdekat dan aktivitas terbaru memakai data nyata tanpa reservasi batal di daftar', function () {
    Reservation::query()->update(['created_at' => now()->subDay()]);

    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('upcoming', fn ($upcoming): bool => $upcoming->pluck('code')->all() === [$this->nadia->code, $this->bima->code])
        ->assertSee('Nadia Putri')
        ->assertSee(route('admin.reservations.show', $this->nadia->code), false)
        ->assertSee($this->cancelled->code.' dibatalkan oleh tamu')
        ->assertSee('DP B1, B2 · Nadia masuk Rp 125.000');
});

test('dashboard menampilkan chip mode Room Map dan legenda tiap mode', function () {
    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Reservasi', 'Pembayaran', 'Check-in', 'Sesi'])
        ->assertSee('x-bind:data-view="mode"', false)
        ->assertSee('Bayar di tempat (tanpa DP)')
        ->assertSee('Sesi berikutnya 10:00')
        ->assertSee('Slot Omakase: 10:00');
});

test('pengingat muncul untuk jam café besok yang belum diatur dan PIN bawaan', function () {
    $this->actingAsAdminWithPin(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('reminders', fn (array $reminders): bool => array_column($reminders, 'title') === ['Atur jam Café besok', 'Anda masih memakai PIN bawaan']);

    CafeHourOverride::create(['date' => '2026-12-13', 'open_time' => '10:00:00', 'close_time' => '16:00:00', 'is_closed' => false]);

    $this->actingAsAdminWithPin(User::factory()->admin()->create(['pin' => '135790']))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('reminders', [])
        ->assertSee('Tidak ada yang perlu ditindaklanjuti.');
});
