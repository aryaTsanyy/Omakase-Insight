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

/**
 * Cek Reservasi (Figma "8 · Cek Reservasi dan Ulasan": 01 Input, 01b Tidak ditemukan, 02 Hasil, 03 Konfirmasi batal,
 * 04 Dibatalkan). A guest on another browser proves the reservation is theirs with code + WhatsApp number; from then on
 * ReservationAccess lets this browser open the result, the Session Pass, and cancel.
 */
class ReservationCheckController extends Controller
{
    /**
     * 01 Input: code and WhatsApp number.
     */
    public function create(): View
    {
        return view('site.reservations.check');
    }

    /**
     * Match code + number, remember the reservation for this browser and show the result.
     */
    public function store(CheckReservationRequest $request): RedirectResponse
    {
        $reservation = $request->reservation();

        ReservationAccess::remember($request, $reservation);

        return redirect()->route('site.reservations.manage', $reservation);
    }

    /**
     * 02 Hasil (confirmed) or 04 Dibatalkan.
     */
    public function show(Request $request, Reservation $reservation): View|RedirectResponse
    {
        abort_unless(ReservationAccess::allows($request, $reservation), 403, 'Buka reservasi ini lewat Cek Reservasi.');

        $reservation->expireIfLapsed();

        // A hold still running belongs to the wizard; a lapsed one never became a reservation.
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

    /**
     * "Ya, batalkan": cancel and free the seats at once. A paid DP is refunded manually by the owner via WhatsApp.
     */
    public function cancel(CancelOwnReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->cancelByGuest();

        return redirect()->route('site.reservations.manage', $reservation);
    }
}
