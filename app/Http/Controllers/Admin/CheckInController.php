<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckInLookupRequest;
use App\Http\Requests\Admin\CheckInRequest;
use App\Http\Requests\Admin\UndoCheckInRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Check-in by click (Figma: Check-in valid 121:2510, kode tidak ditemukan 121:2818, sudah dipakai 121:3113).
 * The admin types the pass code; scanning the barcode comes later (PRD).
 */
class CheckInController extends Controller
{
    /**
     * Code form plus the result card for the typed code.
     */
    public function index(CheckInLookupRequest $request): View
    {
        $code = $request->code();
        $reservation = $code ? Reservation::with(['guest', 'seats'])->where('code', $code)->first() : null;
        $reservation?->expireIfLapsed();

        $today = Reservation::query()
            ->whereDate('date', today())
            ->where('status', Reservation::STATUS_CONFIRMED);

        return view('admin.check-in.index', [
            'code' => $code,
            'reservation' => $reservation,
            'state' => $code ? $this->state($reservation) : null,
            'guestsToday' => (int) (clone $today)->sum('guest_count'),
            'presentToday' => (int) (clone $today)->where('attendance', 'present')->sum('guest_count'),
        ]);
    }

    /**
     * "Tandai hadir & lunas" or "Hanya tandai hadir".
     */
    public function store(CheckInRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->setAttendance('present');

        if ($request->boolean('settle') && $reservation->payment_status !== 'paid') {
            $reservation->markPaidOnSite();
        }

        return redirect()
            ->route('admin.check-in.index', ['code' => $reservation->code])
            ->with('success', ($reservation->guest?->name ?? 'Tamu').' sudah check-in'.($request->boolean('settle') ? ' dan lunas.' : '.'));
    }

    /**
     * "Batalkan check-in": back to Belum hadir.
     */
    public function destroy(UndoCheckInRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->setAttendance('pending');

        return redirect()
            ->route('admin.check-in.index', ['code' => $reservation->code])
            ->with('success', 'Check-in '.$reservation->code.' dibatalkan.');
    }

    /**
     * Which result card to show: valid, not_found, used, cancelled, expired, unpaid or other_day.
     */
    private function state(?Reservation $reservation): string
    {
        return match (true) {
            $reservation === null => 'not_found',
            $reservation->status === Reservation::STATUS_CANCELLED => 'cancelled',
            $reservation->status === Reservation::STATUS_EXPIRED => 'expired',
            $reservation->status === Reservation::STATUS_HOLD => 'unpaid',
            $reservation->attendance === 'present' => 'used',
            ! $reservation->date->isToday() => 'other_day',
            default => 'valid',
        };
    }
}
