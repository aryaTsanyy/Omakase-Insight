<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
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
