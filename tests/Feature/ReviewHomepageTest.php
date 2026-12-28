<?php

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

// Ulasan di homepage (Seyla): partial site/reviews/_home.

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-11 10:00')); // Jumat
});

test('ulasan yang disetujui tampil di homepage', function () {
    $member = User::factory()->create(['name' => 'Nadia Putri']);
    $reservation = Reservation::factory()->present()->create(['guest_id' => Guest::factory()->create(['user_id' => $member->id])->id]);
    Review::factory()->create(['reservation_id' => $reservation->id, 'user_id' => $member->id, 'status' => 'approved', 'approved_at' => now(), 'body' => 'Ruangannya tenang sekali.', 'show_first_name' => true]);

    $this->get('/')->assertSee('What guests say')->assertSee('Ruangannya tenang sekali.')->assertSee('Nadia');
});
