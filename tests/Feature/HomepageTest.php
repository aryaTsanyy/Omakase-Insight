<?php

use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-11 10:00')); // Jumat
});

test('homepage menampilkan semua section berurutan', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['A place to', 'The pause', 'book the omakase.', 'id="cafe"', 'id="omakase"', 'id="schedule"', 'id="work-here"', 'Work from café', 'House rules', 'Eight seats.', 'id="visit"', 'Do I need to book?', 'Leave it to us.'], false);
});

test('denah live menghitung kursi bar yang masih kosong', function () {
    $session = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00', 'capacity' => 3, 'is_closed' => false]);
    Reservation::factory()->omakase($session)->create(['status' => Reservation::STATUS_CONFIRMED, 'hold_expires_at' => null])
        ->seats()->attach(Seat::where('code', 'B1')->value('id'));

    $this->getJson(route('site.live'))
        ->assertOk()
        ->assertJsonCount(8, 'data')
        ->assertJsonPath('data.0', ['code' => 'B1', 'status' => 'booked'])
        ->assertJsonPath('bar', ['free' => 2, 'total' => 3, 'text' => 'Next omakase sitting: Sat 12 Dec, 10:00.'])
        ->assertJsonPath('table', ['free' => 5, 'total' => 5, 'text' => 'The café is open right now.']);

    $this->get('/')
        ->assertSee('data-room-map', false)
        ->assertSee('2 / 3')
        ->assertSee('5 / 5');
});
