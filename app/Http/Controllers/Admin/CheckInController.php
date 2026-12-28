<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckInLookupRequest;
use App\Http\Requests\Admin\CheckInRequest;
use App\Http\Requests\Admin\UndoCheckInRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function index(CheckInLookupRequest $request): View
    {
        $code = $request->code();
        $reservation = $code ? Reservation::with(['guest', 'seats'])->where('code', $code)->first() : null;
        $reservation?->expireIfLapsed();

        $today = Reservation::query()
            ->whereDate('date', today())
            ->where('status', Reservation::STATUS_CONFIRMED);

        return view($request->ajax() ? 'admin.check-in._result' : 'admin.check-in.index', [
            'code' => $code,
            'reservation' => $reservation,
            'state' => $code ? $this->state($reservation) : null,
            'guestsToday' => (int) (clone $today)->sum('guest_count'),
            'presentToday' => (int) (clone $today)->where('attendance', 'present')->sum('guest_count'),
            'waiting' => (clone $today)->where('attendance', 'pending')->with(['guest', 'seats'])->orderBy('start_time')->get(),
        ]);
    }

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

    public function destroy(UndoCheckInRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->setAttendance('pending');

        return redirect()
            ->route('admin.check-in.index', ['code' => $reservation->code])
            ->with('success', 'Check-in '.$reservation->code.' dibatalkan.');
    }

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
