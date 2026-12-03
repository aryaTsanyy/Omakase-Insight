<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Seed reviews for the sample member's attended visits: one approved (with reply), one pending and one hidden.
     * One attended visit is left without a review so the review form can be tested.
     */
    public function run(): void
    {
        $member = User::where('email', 'member@omakase.test')->firstOrFail();

        $visits = $member->reservations()
            ->where('attendance', 'present')
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $reviews = [
            ['rating' => 5, 'body' => 'Tiga cangkir, satu obrolan yang tidak terburu-buru. Petrichor-nya benar-benar seperti hujan pertama.', 'status' => 'approved', 'reply' => 'Terima kasih sudah datang, sampai jumpa di Season 02!'],
            ['rating' => 4, 'body' => 'Suka konsepnya. Kursinya agak sempit, tapi brewer-nya ramah dan menjelaskan tiap cup dengan detail.', 'status' => 'pending', 'reply' => null],
            ['rating' => 3, 'body' => 'Enak, tapi sesi saya molor sepuluh menit.', 'status' => 'hidden', 'reply' => null],
        ];

        foreach ($reviews as $index => $review) {
            /** @var Reservation|null $visit */
            $visit = $visits->get($index);

            if ($visit === null) {
                break;
            }

            Review::create([
                'reservation_id' => $visit->id,
                'user_id' => $member->id,
                'rating' => $review['rating'],
                'body' => $review['body'],
                'show_first_name' => true,
                'status' => $review['status'],
                'approved_at' => $review['status'] === 'approved' ? now() : null,
                'reply' => $review['reply'],
                'replied_at' => $review['reply'] ? now() : null,
            ]);
        }
    }
}
