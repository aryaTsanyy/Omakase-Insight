<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Admin dashboard (Figma "Admin / 01b Dashboard (Room Map)" 94:1399), owner only after the PIN. The Room Map 3D
     * polls admin.seats.status by itself; everything else is read from the database when the page opens.
     */
    public function __invoke(Request $request, AdminDashboard $dashboard): View
    {
        $next = $dashboard->nextSession();

        return view('admin.dashboard', [
            'summary' => $dashboard->today(),
            'nextSession' => $next,
            'unpaid' => $dashboard->unpaid(),
            'upcoming' => $dashboard->upcoming(),
            'activity' => $dashboard->activity(),
            'composition' => $dashboard->seatComposition($next['session'] ?? null),
            'dpPerDay' => $dashboard->dpPerSessionDay(),
            'reminders' => $dashboard->reminders($request->user()),
        ]);
    }
}
