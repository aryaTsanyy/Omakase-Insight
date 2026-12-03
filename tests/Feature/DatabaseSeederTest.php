<?php

use App\Models\CafeHour;
use App\Models\MenuItem;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Seat;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

test('seeder creates the fixed seats, cafe hours and four upcoming weekends of sessions', function () {
    expect(Seat::orderBy('sort_order')->pluck('code')->all())->toBe(['B1', 'B2', 'B3', 'T1', 'T2', 'T3', 'T4', 'T5'])
        ->and(CafeHour::count())->toBe(7)
        ->and(OmakaseSession::where('date', '>=', today())->count())->toBeGreaterThanOrEqual(24);
});

test('seeder creates the omakase setlist and everyday menu', function () {
    expect(MenuItem::visible()->category(MenuItem::CATEGORY_OMAKASE)->count())->toBe(4)
        ->and(MenuItem::visible()->category(MenuItem::CATEGORY_EVERYDAY)->count())->toBeGreaterThan(0)
        ->and(MenuItem::archived()->count())->toBe(1);
});

test('sample member has attended visits with one still free for a new review', function () {
    $member = User::where('email', 'member@omakase.test')->firstOrFail();

    $attended = $member->reservations()->where('attendance', 'present')->get();

    expect($attended)->toHaveCount(4)
        ->and(Review::whereIn('reservation_id', $attended->pluck('id'))->count())->toBe(3)
        ->and(Review::approved()->count())->toBe(1);
});

test('seeded reservations have generated codes and daily cafe bookings are paid at the venue', function () {
    expect(Reservation::pluck('code')->every(fn (string $code) => preg_match('/^OI-\d{4}-\d{2}$/', $code) === 1))->toBeTrue()
        ->and(Reservation::where('service_type', Reservation::SERVICE_DAILY_CAFE)->pluck('payment_status')->unique()->all())->toBe(['pay_at_venue'])
        ->and(Reservation::where('service_type', Reservation::SERVICE_DAILY_CAFE)->has('payments')->count())->toBe(0);
});
