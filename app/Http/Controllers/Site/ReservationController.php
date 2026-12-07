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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Omakase reservation wizard for guests and members (Figma "2 · Reservasi non-member" and "3 · Reservasi member"):
 * 01 Visit & Schedule → 02 Take a seat (hold 10 minutes) → 03 Guest Form → 04 Payment (simulated) → Session Pass.
 */
class ReservationController extends Controller
{
    /**
     * Step 01: pick a day and a batch from the upcoming, open Omakase sessions.
     */
    public function create(Request $request): View
    {
        $sessions = OmakaseSession::query()
            ->whereDate('date', '>=', today())
            ->where('is_closed', false)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->reject(fn (OmakaseSession $session): bool => $this->startsAt($session)->isPast())
            ->groupBy(fn (OmakaseSession $session): string => $session->date->toDateString());

        $selectedDate = $sessions->has((string) $request->query('date'))
            ? (string) $request->query('date')
            : $sessions->keys()->first();

        $month = Carbon::parse($request->query('month') ?: $selectedDate ?: today())->startOfMonth();

        return view('site.reservations.create', [
            'sessionDates' => $sessions->keys(),
            'selectedDate' => $selectedDate,
            'daySessions' => $selectedDate ? $sessions->get($selectedDate) : collect(),
            'month' => $month,
        ]);
    }

    /**
     * Step 02: seat buttons B1–B3 with their status at the moment the page opens (no polling yet).
     */
    public function seats(OmakaseSession $omakaseSession, SeatStatus $seatStatus): View
    {
        return view('site.reservations.seats', [
            'session' => $omakaseSession,
            'startsAt' => $this->startsAt($omakaseSession),
            'seats' => $seatStatus->forSession($omakaseSession),
            'tableSeats' => Seat::where('zone', Seat::ZONE_TABLE)->orderBy('sort_order')->pluck('code'),
        ]);
    }

    /**
     * Hold the chosen seats for 10 minutes. The seat rows are locked and their status computed again inside the
     * transaction, so two guests pressing the button at the same time can never get the same seat.
     */
    public function hold(HoldSeatsRequest $request, OmakaseSession $omakaseSession, SeatStatus $seatStatus): RedirectResponse
    {
        $codes = $request->validated('seats');

        $reservation = DB::transaction(function () use ($codes, $omakaseSession, $seatStatus): ?Reservation {
            $seats = Seat::whereIn('code', $codes)->lockForUpdate()->get();

            if (SeatStatus::unavailable($seatStatus->forSession($omakaseSession), $codes) !== []) {
                return null;
            }

            $startsAt = $this->startsAt($omakaseSession);
            $total = Reservation::OMAKASE_SEAT_PRICE * $seats->count();

            $reservation = Reservation::create([
                'service_type' => Reservation::SERVICE_OMAKASE,
                'omakase_session_id' => $omakaseSession->id,
                'date' => $omakaseSession->date->toDateString(),
                'start_time' => $startsAt->format('H:i:s'),
                'end_time' => $startsAt->copy()->addMinutes($omakaseSession->duration_minutes)->format('H:i:s'),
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

    /**
     * Step 03: guest data, pre-filled for a logged-in member. The hold countdown is shown at the top.
     */
    public function guest(Request $request, Reservation $reservation): View|RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        $user = $request->user();
        $memberGuest = $user && ! $user->isAdmin() ? $user->guest : null;

        return view('site.reservations.guest', [
            'reservation' => $reservation->load(['seats', 'omakaseSession', 'guest']),
            'prefill' => $reservation->guest ?? $memberGuest ?? ($user && ! $user->isAdmin() ? $user : null),
            'isMember' => $memberGuest !== null,
        ]);
    }

    /**
     * Save the guest data: the member's own guest record, or the guest with the same WhatsApp number (one person,
     * one row), or a new guest.
     */
    public function saveGuest(GuestDetailsRequest $request, Reservation $reservation): RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        $data = $request->validated();
        $guest = $this->resolveGuest($request, $data);

        $reservation->update([
            'guest_id' => $guest->id,
            'notes' => $data['notes'] ?? null,
            'agreed_rules_at' => now(),
        ]);

        return redirect()->route('site.reservations.payment', $reservation);
    }

    /**
     * "Kembali" from the Guest Form: release the held seats right away and go back to the seat buttons.
     */
    public function release(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless(ReservationAccess::allows($request, $reservation), 403);

        if ($reservation->status === Reservation::STATUS_HOLD) {
            $reservation->update(['status' => Reservation::STATUS_EXPIRED, 'hold_expires_at' => now()]);
        }

        return redirect()->route('site.reservations.seats', $reservation->omakase_session_id);
    }

    /**
     * Step 04: simulated QRIS payment of the 50% DP while the hold is still running.
     */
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

    /**
     * Handle the simulation button. Success: DP recorded, reservation confirmed (still "Belum lunas").
     * Failed: nothing changes, the seats stay held until the timer runs out.
     */
    public function pay(SimulatePaymentRequest $request, Reservation $reservation): RedirectResponse
    {
        if ($redirect = $this->redirectUnlessHeld($request, $reservation)) {
            return $redirect;
        }

        if ($reservation->guest_id === null) {
            return redirect()->route('site.reservations.guest', $reservation);
        }

        if ($request->validated('result') === SimulatePaymentRequest::RESULT_FAILED) {
            $reservation->payments()->create([
                'type' => 'dp',
                'method' => 'qris_simulated',
                'amount' => $reservation->dp_amount,
                'status' => 'failed',
                'reference' => 'SIM-'.Str::upper(Str::random(8)),
            ]);

            return back()->withErrors([
                'result' => 'Pembayaran gagal (simulasi). Kursi masih ditahan sampai '.$reservation->hold_expires_at->format('H:i').' WIB, silakan coba lagi.',
            ]);
        }

        DB::transaction(function () use ($reservation): void {
            $reservation->payments()->create([
                'type' => 'dp',
                'method' => 'qris_simulated',
                'amount' => $reservation->dp_amount,
                'status' => 'success',
                'reference' => 'SIM-'.Str::upper(Str::random(8)),
                'paid_at' => now(),
            ]);

            $reservation->update([
                'status' => Reservation::STATUS_CONFIRMED,
                'payment_status' => 'unpaid',
                'hold_expires_at' => null,
            ]);
        });

        return redirect()->route('site.reservations.show', $reservation)->with('success', 'DP berhasil dibayar. Kursimu sudah terkonfirmasi.');
    }

    /**
     * Session Pass of a confirmed reservation.
     */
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

    /**
     * Shared checks for the steps that need a running hold. Returns a redirect when the step cannot continue.
     */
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

    /**
     * Find or create the guest record for the submitted form.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveGuest(Request $request, array $data): Guest
    {
        $user = $request->user();
        $isMember = $user !== null && ! $user->isAdmin();

        if ($isMember && $user->guest !== null) {
            return $user->guest;
        }

        $guest = Guest::firstOrNew(['phone' => Guest::normalizePhone($data['phone'])]);

        // Fill only what is still empty, so someone who knows a number cannot rename another guest.
        $guest->name ??= $data['name'];
        $guest->email ??= $data['email'] ?? null;
        $guest->background ??= $data['background'] ?? null;

        if ($isMember && $guest->user_id === null) {
            $guest->user_id = $user->id;
        }

        $guest->save();

        return $guest;
    }

    /**
     * Date and start time of a session combined (Asia/Jakarta).
     */
    private function startsAt(OmakaseSession $session): Carbon
    {
        return Carbon::parse($session->date->toDateString().' '.$session->start_time);
    }
}
