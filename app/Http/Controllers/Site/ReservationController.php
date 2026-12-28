<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestDetailsRequest;
use App\Http\Requests\HoldSeatsRequest;
use App\Http\Requests\SimulatePaymentRequest;
use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Services\ReservationAccess;
use App\Services\SeatStatus;
use App\Services\VisitSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

// Alur: pilih jadwal, pilih kursi (ditahan 10 menit), data tamu, bayar DP, Session Pass.
class ReservationController extends Controller
{
    public function create(Request $request, VisitSchedule $schedule): View
    {
        return view('site.reservations.create', $schedule->page($request, VisitSchedule::OMAKASE));
    }

    public function seats(OmakaseSession $omakaseSession, SeatStatus $seatStatus): View
    {
        return view('site.reservations.seats', [
            'session' => $omakaseSession,
            'startsAt' => $omakaseSession->startsAt(),
            'seats' => $seatStatus->forSession($omakaseSession),
            'tableSeats' => Seat::where('zone', Seat::ZONE_TABLE)->orderBy('sort_order')->pluck('code'),
        ]);
    }

    // Baris kursi dikunci lalu dicek ulang, supaya dua pemesan tidak mendapat kursi yang sama.
    public function hold(HoldSeatsRequest $request, OmakaseSession $omakaseSession, SeatStatus $seatStatus): RedirectResponse
    {
        $codes = $request->validated('seats');

        $reservation = DB::transaction(function () use ($codes, $omakaseSession, $seatStatus): ?Reservation {
            $seats = Seat::whereIn('code', $codes)->lockForUpdate()->get();

            if (SeatStatus::unavailable($seatStatus->forSession($omakaseSession), $codes) !== []) {
                return null;
            }

            $total = Reservation::OMAKASE_SEAT_PRICE * $seats->count();

            $reservation = Reservation::create([
                'service_type' => Reservation::SERVICE_OMAKASE,
                'omakase_session_id' => $omakaseSession->id,
                'date' => $omakaseSession->date->toDateString(),
                'start_time' => $omakaseSession->startsAt()->format('H:i:s'),
                'end_time' => $omakaseSession->endsAt()->format('H:i:s'),
                'guest_count' => $seats->count(),
                'status' => Reservation::STATUS_HOLD,
                'hold_expires_at' => now()->addMinutes(Reservation::HOLD_MINUTES),
                'payment_status' => 'unpaid',
                'total_amount' => $total,
                'dp_amount' => intdiv($total, 2),
            ]);

            $reservation->seats()->attach($seats->pluck('id'));

            return $reservation;
        });

        if ($reservation === null) {
            return back()->withInput()->withErrors(['seats' => 'Kursi baru saja diambil tamu lain. Pilih kursi lain.']);
        }

        ReservationAccess::remember($request, $reservation);

        return redirect()->route('site.reservations.guest', $reservation);
    }

    public function guest(Request $request, Reservation $reservation): View|RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        $member = $request->user()?->isAdmin() ? null : $request->user();

        return view('site.reservations.guest', [
            'reservation' => $reservation->load(['seats', 'omakaseSession', 'guest']),
            'prefill' => $reservation->guest ?? $member?->guest ?? $member,
            'isMember' => $member?->guest !== null,
        ]);
    }

    public function saveGuest(GuestDetailsRequest $request, Reservation $reservation): RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        $data = $request->validated();
        $guest = Guest::resolveForBooking($request->user(), $data);

        $reservation->update([
            'guest_id' => $guest->id,
            'notes' => $data['notes'] ?? null,
            'agreed_rules_at' => now(),
        ]);

        return redirect()->route('site.reservations.payment', $reservation);
    }

    public function release(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless(ReservationAccess::allows($request, $reservation), 403);

        if ($reservation->status === Reservation::STATUS_HOLD) {
            $reservation->update(['status' => Reservation::STATUS_EXPIRED, 'hold_expires_at' => now()]);
        }

        return redirect()->route('site.reservations.seats', $reservation->omakase_session_id);
    }

    public function payment(Request $request, Reservation $reservation): View|RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        if ($reservation->guest_id === null) {
            return redirect()->route('site.reservations.guest', $reservation);
        }

        return view('site.reservations.payment', [
            'reservation' => $reservation->load(['seats', 'omakaseSession', 'guest']),
        ]);
    }

    public function pay(SimulatePaymentRequest $request, Reservation $reservation): RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        if ($reservation->guest_id === null) {
            return redirect()->route('site.reservations.guest', $reservation);
        }

        $payment = [
            'type' => 'dp',
            'method' => 'qris_simulated',
            'amount' => $reservation->dp_amount,
            'reference' => 'SIM-'.Str::upper(Str::random(8)),
        ];

        if ($request->validated('result') === SimulatePaymentRequest::RESULT_FAILED) {
            $reservation->payments()->create([...$payment, 'status' => 'failed']);

            return back()->withErrors([
                'result' => 'Pembayaran gagal (simulasi). Kursi masih ditahan sampai '.$reservation->hold_expires_at->format('H:i').' WIB, silakan coba lagi.',
            ]);
        }

        DB::transaction(function () use ($reservation, $payment): void {
            $reservation->payments()->create([...$payment, 'status' => 'success', 'paid_at' => now()]);

            $reservation->update([
                'status' => Reservation::STATUS_CONFIRMED,
                'payment_status' => 'unpaid',
                'hold_expires_at' => null,
            ]);
        });

        return redirect()->route('site.reservations.show', $reservation)->with('success', 'DP berhasil dibayar. Kursimu sudah terkonfirmasi.');
    }

    public function show(Request $request, Reservation $reservation): View|RedirectResponse
    {
        abort_unless(ReservationAccess::allows($request, $reservation), 403, 'Buka reservasi ini lewat Cek Reservasi.');

        $reservation->expireIfLapsed();

        if ($reservation->status === Reservation::STATUS_HOLD) {
            return redirect()->route($reservation->guest_id ? 'site.reservations.payment' : 'site.reservations.guest', $reservation);
        }

        return view('site.reservations.show', [
            'reservation' => $reservation->load(['seats', 'omakaseSession', 'guest', 'payments']),
        ]);
    }

    private function redirectUnlessHeld(Request $request, Reservation $reservation): ?RedirectResponse
    {
        abort_unless(ReservationAccess::allows($request, $reservation), 403, 'Buka reservasi ini lewat Cek Reservasi.');

        $reservation->expireIfLapsed();

        return match ($reservation->status) {
            Reservation::STATUS_HOLD => null,
            Reservation::STATUS_CONFIRMED => redirect()->route('site.reservations.show', $reservation),
            default => redirect()
                ->route('site.reservations.seats', $reservation->omakase_session_id)
                ->withErrors(['seats' => 'Waktu tahan kursi (10 menit) sudah habis. Silakan pilih kursi lagi.']),
        };
    }
}
