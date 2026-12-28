<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Http\Request;

// Yang boleh membuka reservasi: browser pembuatnya, member pemiliknya, atau admin.
class ReservationAccess
{
    public const SESSION_KEY = 'reservation_codes';

    public static function remember(Request $request, Reservation $reservation): void
    {
        $codes = $request->session()->get(self::SESSION_KEY, []);

        $request->session()->put(self::SESSION_KEY, array_unique([...$codes, $reservation->code]));
    }

    public static function allows(Request $request, Reservation $reservation): bool
    {
        $user = $request->user();

        return in_array($reservation->code, $request->session()->get(self::SESSION_KEY, []), true)
            || $user?->isAdmin()
            || ($user !== null && $reservation->guest?->user_id === $user->id);
    }
}
