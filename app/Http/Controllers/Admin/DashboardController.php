<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Admin dashboard (owner only, after the PIN).
     */
    public function __invoke(): View
    {
        return view('admin.dashboard');
    }
}
