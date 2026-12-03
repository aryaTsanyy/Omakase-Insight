<?php

namespace Database\Seeders;

use App\Models\Seat;
use Illuminate\Database\Seeder;

class SeatSeeder extends Seeder
{
    /**
     * Seed the fixed 8 seats: B1–B3 at the bar (Omakase) and T1–T5 at the shared table (Daily café).
     */
    public function run(): void
    {
        $seats = [
            ['code' => 'B1', 'zone' => Seat::ZONE_BAR],
            ['code' => 'B2', 'zone' => Seat::ZONE_BAR],
            ['code' => 'B3', 'zone' => Seat::ZONE_BAR],
            ['code' => 'T1', 'zone' => Seat::ZONE_TABLE],
            ['code' => 'T2', 'zone' => Seat::ZONE_TABLE],
            ['code' => 'T3', 'zone' => Seat::ZONE_TABLE],
            ['code' => 'T4', 'zone' => Seat::ZONE_TABLE],
            ['code' => 'T5', 'zone' => Seat::ZONE_TABLE],
        ];

        foreach ($seats as $index => $seat) {
            Seat::create([...$seat, 'sort_order' => $index + 1]);
        }
    }
}
