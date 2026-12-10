<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Services\SeatStatus;
use Illuminate\Support\Carbon;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**

     * Admin dashboard (owner only, after the PIN). The Room Map 3D polls admin.seats.status by itself; the session
     * here is only for the heading above the map.
     */
    public function __invoke(): View
    {
        $session = SeatStatus::currentOrNextSession();

        return view('admin.dashboard', [
            'mapSession' => $session,
            'mapSessionStartsAt' => $session ? Carbon::parse($session->date->toDateString().' '.$session->start_time) : null,
        ]);

    }
}
