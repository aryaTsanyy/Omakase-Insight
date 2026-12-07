<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Http\Request;

/**
 * Who may open a reservation page (Guest Form, Payment, Session Pass) without knowing anything else:
 * the browser that made it (its code is kept in the session), the member who owns it, or the admin.
 * Anyone else uses Cek Reservasi (code + WhatsApp number), which also calls remember().
 */
class ReservationAccess
{
    /** Session key holding the reservation codes this browser may open. */
    public const SESSION_KEY = 'reservation_codes';

    /**
     * Let this browser open the reservation from now on.
     */
    public static function remember(Request $request, Reservation $reservation): void
    {
        $codes = $request->session()->get(self::SESSION_KEY, []);

        if (! in_array($reservation->code, $codes, true)) {
            $request->session()->put(self::SESSION_KEY, [...$codes, $reservation->code]);
        }
    }

    /**
     * Whether the current visitor may open the reservation.
     */
    public static function allows(Request $request, Reservation $reservation): bool
    {
        if (in_array($reservation->code, $request->session()->get(self::SESSION_KEY, []), true)) {
            return true;
        }

        $user = $request->user();

        if ($user === null) {
            return false;
        }

        return $user->isAdmin()
            || ($reservation->guest !== null && $reservation->guest->user_id === $user->id);
    }
}
