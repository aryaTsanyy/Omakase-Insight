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

// Daily café tanpa DP dan tanpa hold. Reservasi baru disimpan di langkah terakhir.
class CafeReservationController extends Controller
{
    public function create(Request $request, VisitSchedule $schedule): View
    {
        return view('site.reservations.create', $schedule->page($request, VisitSchedule::CAFE));
    }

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

    public function guest(CafeSeatsRequest $request): View
    {
        $member = $request->user()?->isAdmin() ? null : $request->user();

        return view('site.reservations.cafe-guest', [
            'visit' => $request->visitQuery(),
            'startsAt' => $request->visitStartsAt(),
            'endsAt' => $request->visitEndsAt(),
            'seatCodes' => $request->seatCodes(),
            'prefill' => $member?->guest ?? $member,
            'isMember' => $member?->guest !== null,
        ]);
    }

    // Baris kursi dikunci lalu dicek ulang, supaya dua pemesan tidak mendapat kursi yang sama.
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
