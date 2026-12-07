<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminSeatStatusResource;
use App\Models\OmakaseSession;
use App\Services\SeatStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Seat status for the admin Room Map 3D (dashboard, polling every 5 seconds). Unlike the public API it carries the
 * guest's first name and payment state, so it sits behind auth + admin + pin.
 */
class SeatStatusController extends Controller
{
    /**
     * GET /admin/seats/status: all 8 seats. B1–B3 follow ?session= (default: the Omakase session running now or the
     * next one), T1–T5 follow Daily café from now for one hour.
     */
    public function __invoke(Request $request, SeatStatus $seatStatus): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'session' => ['nullable', 'integer', 'exists:omakase_sessions,id'],
        ]);

        $session = isset($validated['session'])
            ? OmakaseSession::find($validated['session'])
            : SeatStatus::currentOrNextSession();

        $now = now();
        $seats = ($session ? $seatStatus->forSession($session) : collect())
            ->concat($seatStatus->forCafe($now->toDateString(), $now->format('H:i:s'), 1))
            ->values();

        return AdminSeatStatusResource::collection($seats)->additional([
            'session' => $session ? [
                'id' => $session->id,
                'date' => $session->date->toDateString(),
                'start_time' => substr($session->start_time, 0, 5),
            ] : null,
            'server_time' => $now->toIso8601String(),
        ]);
    }
}
