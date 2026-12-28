<?php

use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

/*
| Homepage (Arya). Tes isi menu, jadwal, dan ulasan ada di MenuHomepageTest (Jani), ScheduleHomepageTest (Rafi),
| dan ReviewHomepageTest (Seyla).
*/

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-11 10:00')); // Jumat
});

test('homepage menampilkan semua section berurutan', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['A place to', 'The pause', 'book the omakase.', 'id="cafe"', 'id="omakase"', 'id="schedule"', 'id="work-here"', 'Work from café', 'Kartu Insight', 'House rules', 'Eight seats.', 'id="visit"', 'Do I need to book?', 'Leave it to us.'], false);
});

test('kartu live menghitung kursi bar yang masih kosong', function () {
    $session = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00', 'capacity' => 3, 'is_closed' => false]);
    Reservation::factory()->omakase($session)->create(['status' => Reservation::STATUS_CONFIRMED, 'hold_expires_at' => null])
        ->seats()->attach(Seat::where('code', 'B1')->value('id'));

    $this->get(route('site.live'))
        ->assertOk()
        ->assertSee('2 / 3')
        ->assertSee('Next omakase sitting: Sat 12 Dec, 10:00.')
        ->assertSee('The café is open, 5 of 5 table seats are free right now.')
        ->assertDontSee('<html', false);
});
