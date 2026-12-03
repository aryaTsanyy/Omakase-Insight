<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Order matters: tables referenced by foreign keys come first.
     * Model events stay on, so Reservation generates its OI-MMDD-NN code itself.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SeatSeeder::class,
            CafeHourSeeder::class,
            OmakaseSessionSeeder::class,
            MenuItemSeeder::class,
            GuestSeeder::class,
            ReservationSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
