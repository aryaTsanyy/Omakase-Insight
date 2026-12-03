<?php

namespace Database\Seeders;

use App\Models\OmakaseSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OmakaseSessionSeeder extends Seeder
{
    /**
     * Seed Omakase sessions for every Saturday and Sunday: the last weekend before today (for history and reviews)
     * and the next 4 weekends, 3 batches per day at 10:00, 12:30 and 15:00.
     */
    public function run(): void
    {
        $batches = [
            '10:00:00' => 'Hobbies you picked up as an adult',
            '12:30:00' => 'Slow living in a fast city',
            '15:00:00' => 'A place in Purwokerto you keep going back to',
        ];

        $saturday = static::pastSaturday();

        for ($week = 0; $week <= 4; $week++) {
            foreach ([0, 1] as $dayOffset) {
                $date = $saturday->copy()->addWeeks($week)->addDays($dayOffset);

                foreach ($batches as $startTime => $topic) {
                    OmakaseSession::create([
                        'date' => $date->toDateString(),
                        'start_time' => $startTime,
                        'duration_minutes' => 75,
                        'brewer_name' => 'Alif Gibran',
                        'shared_topic' => $topic,
                        'capacity' => 3,
                        'is_closed' => false,
                    ]);
                }
            }
        }
    }

    /**
     * The most recent Saturday strictly before today; its sessions are already in the past.
     */
    public static function pastSaturday(): Carbon
    {
        return Carbon::today()->subDay()->startOfWeek(Carbon::SATURDAY);
    }
}
