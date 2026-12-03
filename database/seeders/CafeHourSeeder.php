<?php

namespace Database\Seeders;

use App\Models\CafeHour;
use Illuminate\Database\Seeder;

class CafeHourSeeder extends Seeder
{
    /**
     * Seed the standard café hours: Monday–Friday 08:00–19:00, Saturday–Sunday 17:00–20:00.
     */
    public function run(): void
    {
        foreach (range(1, 7) as $dayOfWeek) {
            $isWeekend = $dayOfWeek >= 6;

            CafeHour::create([
                'day_of_week' => $dayOfWeek,
                'open_time' => $isWeekend ? '17:00:00' : '08:00:00',
                'close_time' => $isWeekend ? '20:00:00' : '19:00:00',
                'is_closed' => false,
            ]);
        }
    }
}
