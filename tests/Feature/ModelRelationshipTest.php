<?php

use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use App\Models\Guest;
use App\Models\MenuItem;
use App\Models\OmakaseSession;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationFollowUp;
use App\Models\Review;
use App\Models\Seat;
use App\Models\User;

test('a member reaches reservations through the guest record', function () {
    $member = User::factory()->create();
    $guest = Guest::factory()->for($member)->create();
    Reservation::factory()->count(2)->for($guest)->create();

    expect($member->guest->is($guest))->toBeTrue()
        ->and($member->reservations)->toHaveCount(2)
        ->and($guest->reservations)->toHaveCount(2);
});

test('reservation code follows the OI-MMDD-NN format and is unique', function () {
    $first = Reservation::factory()->create(['date' => '2026-11-28']);
    $second = Reservation::factory()->create(['date' => '2026-11-28']);

    expect($first->code)->toMatch('/^OI-1128-\d{2}$/')
        ->and($second->code)->toMatch('/^OI-1128-\d{2}$/')
        ->and($first->code)->not->toBe($second->code);
});

test('reservation links seats, payments, review and follow ups', function () {
    $session = OmakaseSession::factory()->create();
    $seat = Seat::factory()->bar()->create();
    $reservation = Reservation::factory()->omakase($session)->create();
    $reservation->seats()->attach($seat);

    Payment::factory()->for($reservation)->create();
    ReservationFollowUp::factory()->for($reservation)->create();
    Review::factory()->for($reservation)->create();

    $reservation->refresh();

    expect($reservation->omakaseSession->is($session))->toBeTrue()
        ->and($reservation->seats->pluck('code')->all())->toBe([$seat->code])
        ->and($seat->reservations)->toHaveCount(1)
        ->and($reservation->payments)->toHaveCount(1)
        ->and($reservation->followUps->first()->admin->isAdmin())->toBeTrue()
        ->and($reservation->review)->not->toBeNull();
});

test('active scope counts confirmed reservations and unexpired holds only', function () {
    $session = OmakaseSession::factory()->create();

    $confirmed = Reservation::factory()->omakase($session)->create(['status' => Reservation::STATUS_CONFIRMED]);
    $hold = Reservation::factory()->omakase($session)->create();
    Reservation::factory()->omakase($session)->expiredHold()->create();
    Reservation::factory()->omakase($session)->create(['status' => Reservation::STATUS_CANCELLED]);

    expect(Reservation::active()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$confirmed->id, $hold->id])->sort()->values()->all());
});

test('omakase session seats left subtracts seats of active reservations', function () {
    $session = OmakaseSession::factory()->create(['capacity' => 3]);
    $seats = Seat::factory()->bar()->count(3)->create();

    Reservation::factory()->omakase($session)->create()->seats()->attach($seats[0]);
    Reservation::factory()->omakase($session)->expiredHold()->create()->seats()->attach($seats[1]);

    expect($session->seatsLeft())->toBe(2);
});

test('overlapping scope finds daily cafe reservations that intersect a time range', function () {
    Reservation::factory()->create(['date' => '2026-12-07', 'start_time' => '09:00:00', 'end_time' => '11:00:00']);
    Reservation::factory()->create(['date' => '2026-12-07', 'start_time' => '11:00:00', 'end_time' => '12:00:00']);

    expect(Reservation::overlapping('2026-12-07', '10:00:00', '11:00:00')->count())->toBe(1);
});

test('cafe hours for a date prefer overrides over the weekday standard', function () {
    CafeHour::factory()->create(['day_of_week' => 1, 'open_time' => '08:00:00', 'close_time' => '19:00:00']);
    CafeHourOverride::factory()->create(['date' => '2026-12-14', 'open_time' => '10:00:00', 'close_time' => '14:00:00']);

    expect(CafeHour::forDate('2026-12-07')->first()->open_time)->toBe('08:00:00')
        ->and(CafeHour::forDate('2026-12-14')->first())->toBeInstanceOf(CafeHourOverride::class);
});

test('menu item and review scopes filter what customers see', function () {
    MenuItem::factory()->create();
    MenuItem::factory()->omakase()->create();
    MenuItem::factory()->archived()->create();
    Review::factory()->approved()->create();
    Review::factory()->create();

    expect(MenuItem::visible()->count())->toBe(2)
        ->and(MenuItem::archived()->count())->toBe(1)
        ->and(MenuItem::category(MenuItem::CATEGORY_OMAKASE)->count())->toBe(1)
        ->and(Review::approved()->count())->toBe(1);
});
