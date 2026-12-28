<?php

use App\Models\OmakaseSession;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

// Jadwal sesi di homepage (Rafi): partial site/schedule/_home.

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-11 10:00')); // Jumat
});

test('sesi yang masih ada kursi bisa dipesan, sesi tutup tidak', function () {
    $open = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '10:00:00', 'capacity' => 3, 'is_closed' => false]);
    $closed = OmakaseSession::factory()->create(['date' => '2026-12-12', 'start_time' => '12:30:00', 'capacity' => 3, 'is_closed' => true]);

    $this->get('/')
        ->assertSee('3 of 3 left')
        ->assertSee('Closed')
        ->assertSee(route('site.reservations.seats', $open))
        ->assertDontSee(route('site.reservations.seats', $closed));
});