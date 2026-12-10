<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\CafeSeatsRequest;
use App\Http\Requests\CafeVisitRequest;
use App\Http\Requests\StoreCafeReservationRequest;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Seat;
use App\Services\ReservationAccess;
use App\Services\SeatStatus;
use App\Services\VisitSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Daily café wizard for guests and members (Figma "Non-member / 01 Visit & Schedule (Daily café)", "v2 / Take a Seat /
 * Daily café", "v2 / Your Details / Daily café", "Shared / 05 Session Pass (Daily café)"):
 * 01 day + start time + 1–4 hours → 02 table seats T1–T5 → 03 guest data → Session Pass.
 *
 * PRD: no payment, no hold, no PAID label. Nothing is saved until "Konfirmasi reservasi"; the visit and seats travel
 * in the query string, and the reservation is created confirmed with payment_status pay_at_venue.
 */
class CafeReservationController extends Controller
{
    /**
     * Step 01: the shared Visit & Schedule page with the Daily café panel active (day, start time, 1–4 hours).
     */
    public function create(Request $request, VisitSchedule $schedule): View
    {
        return view('site.reservations.create', $schedule->page($request, VisitSchedule::CAFE));
    }

    /**
     * Step 02: table seats T1–T5 for the whole visit, on the 3D room map (polling /api/cafe/seats).
     */
    public function seats(CafeVisitRequest $request, SeatStatus $seatStatus): View
    {
        $startsAt = $request->visitStartsAt();

        return view('site.reservations.cafe-seats', [
            'visit' => $request->visitQuery(),
            'startsAt' => $startsAt,
            'endsAt' => $request->visitEndsAt(),
            'seats' => $seatStatus->forCafe($startsAt, $startsAt->format('H:i'), $request->visitHours()),
        ]);
    }

    /**
     * Step 03: guest data, pre-filled for a logged-in member. The seats are not held: they are checked again on submit.
     */
    public function guest(CafeSeatsRequest $request): View
    {
        $user = $request->user();
        $memberGuest = $user && ! $user->isAdmin() ? $user->guest : null;

        return view('site.reservations.cafe-guest', [
            'visit' => $request->visitQuery(),
            'startsAt' => $request->visitStartsAt(),
            'endsAt' => $request->visitEndsAt(),
            'seatCodes' => $request->seatCodes(),
            'prefill' => $memberGuest ?? ($user && ! $user->isAdmin() ? $user : null),
            'isMember' => $memberGuest !== null,
        ]);
    }

    /**
     * "Konfirmasi reservasi": lock the seat rows, compute their status again for the whole visit, and save the
     * reservation as confirmed. Two guests submitting at the same moment can never get the same seat and hour.
     */
    public function store(StoreCafeReservationRequest $request, SeatStatus $seatStatus): RedirectResponse
    {
        $data = $request->validated();
        $codes = $request->seatCodes();
        $startsAt = $request->visitStartsAt();
        $endsAt = $request->visitEndsAt();

        $reservation = DB::transaction(function () use ($request, $data, $codes, $startsAt, $endsAt, $seatStatus): ?Reservation {
            $seats = Seat::whereIn('code', $codes)->lockForUpdate()->get();

            if (SeatStatus::unavailable($seatStatus->forCafe($startsAt, $startsAt->format('H:i'), $request->visitHours()), $codes) !== []) {
                return null;
            }

            $guest = Guest::resolveForBooking($request->user(), $data);

            $reservation = Reservation::create([
                'guest_id' => $guest->id,
                'service_type' => Reservation::SERVICE_DAILY_CAFE,
                'date' => $startsAt->toDateString(),
                'start_time' => $startsAt->format('H:i:s'),
                'end_time' => $endsAt->format('H:i:s'),
                'duration_hours' => $request->visitHours(),
                'guest_count' => $seats->count(),
                'notes' => $data['notes'] ?? null,
                'agreed_rules_at' => now(),
                'status' => Reservation::STATUS_CONFIRMED,
                'payment_status' => 'pay_at_venue',
                'total_amount' => 0,
                'dp_amount' => 0,
            ]);

            $reservation->seats()->attach($seats->pluck('id'));

            return $reservation;
        });

        if ($reservation === null) {
            return redirect()
                ->route('site.reservations.cafe.seats', $request->visitQuery())
                ->withErrors(['seats' => 'Kursi baru saja dipesan tamu lain untuk jam itu. Pilih kursi lain.']);
        }

        ReservationAccess::remember($request, $reservation);

        return redirect()->route('site.reservations.show', $reservation)
            ->with('success', 'Reservasi Daily café terkonfirmasi. Pesan menu dan bayar di tempat saat datang.');
    }
}
