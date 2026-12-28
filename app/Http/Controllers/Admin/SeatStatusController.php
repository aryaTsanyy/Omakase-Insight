<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminSeatStatusResource;
use App\Models\OmakaseSession;
use App\Services\SeatStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SeatStatusController extends Controller
{
    public function __invoke(Request $request, SeatStatus $seatStatus): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'session' => ['nullable', 'integer', 'exists:omakase_sessions,id'],
        ]);

        $session = isset($validated['session'])
            ? OmakaseSession::find($validated['session'])
            : SeatStatus::currentOrNextSession();

        return AdminSeatStatusResource::collection($seatStatus->forRoomMap($session))->additional([
            'session' => $session ? [
                'id' => $session->id,
                'date' => $session->date->toDateString(),
                'start_time' => substr($session->start_time, 0, 5),
            ] : null,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
