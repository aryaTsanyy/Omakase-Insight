<?php

use App\Models\MenuItem;
use Database\Seeders\CafeHourSeeder;
use Database\Seeders\SeatSeeder;
use Illuminate\Support\Carbon;

// Menu di homepage (Jani): partial site/menu/_home dan site/menu/_omakase.

beforeEach(function () {
    $this->seed([SeatSeeder::class, CafeHourSeeder::class]);
    $this->travelTo(Carbon::parse('2026-12-11 10:00')); // Jumat
});

test('menu dan course di homepage mengikuti data yang tampil', function () {
    MenuItem::factory()->create(['category' => MenuItem::CATEGORY_EVERYDAY, 'name' => 'Latte Tes', 'price' => 35000, 'is_visible' => true]);
    MenuItem::factory()->create(['category' => MenuItem::CATEGORY_OMAKASE, 'name' => 'Petrichor Tes', 'is_visible' => true]);
    MenuItem::factory()->create(['category' => MenuItem::CATEGORY_EVERYDAY, 'name' => 'Menu Tersembunyi', 'is_visible' => false]);

    $this->get('/')->assertSee('Latte Tes')->assertSee('Rp 35.000')->assertSee('Petrichor Tes')->assertDontSee('Menu Tersembunyi');
});
