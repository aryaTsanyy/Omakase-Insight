<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOwnReservationRequest;
use App\Http\Requests\CheckReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationCheckController extends Controller
{
    public function create(): View
    {
        return view('site.reservations.check');
    }

    public function store(CheckReservationRequest $request): RedirectResponse
    {
        $reservation = $request->reservation();

        ReservationAccess::remember($request, $reservation);

        return redirect()->route('site.reservations.manage', $reservation);
    }

    public function show(Request $request, Reservation $reservation): View|RedirectResponse
    {
        abort_unless(ReservationAccess::allows($request, $reservation), 403, 'Buka reservasi ini lewat Cek Reservasi.');

        $reservation->expireIfLapsed();

        // Hold yang masih berjalan dilanjutkan di wizard.
        if ($reservation->status === Reservation::STATUS_HOLD) {
            return redirect()->route($reservation->guest_id ? 'site.reservations.payment' : 'site.reservations.guest', $reservation);
        }

        if ($reservation->status === Reservation::STATUS_EXPIRED) {
            return redirect()->route('site.reservations.check')
                ->withErrors(['lookup' => 'Reservasi ini sudah kedaluwarsa karena DP tidak dibayar dalam 10 menit.']);
        }

        return view('site.reservations.manage', [
            'reservation' => $reservation->load(['guest', 'seats']),
        ]);
    }

    public function cancel(CancelOwnReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->cancelByGuest();

        return redirect()->route('site.reservations.manage', $reservation);
    }
}
