<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SeatStatusResource;
use App\Models\OmakaseSession;
use App\Services\SeatStatus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public seat status for the wizard and, later, the 3D seat map (polling every 5 seconds).
 */
class SeatStatusController extends Controller
{
    /**
     * GET /api/omakase-sessions/{id}/seats: status of B1–B3 for one session.
     * server_time lets the browser count down a hold without trusting the visitor's clock.
     */
    public function omakase(OmakaseSession $omakaseSession, SeatStatus $seatStatus): AnonymousResourceCollection
    {
        return SeatStatusResource::collection($seatStatus->forSession($omakaseSession))
            ->additional([
                'session' => [
                    'id' => $omakaseSession->id,
                    'date' => $omakaseSession->date->toDateString(),
                    'start_time' => substr($omakaseSession->start_time, 0, 5),
                    'is_closed' => $omakaseSession->is_closed,
                ],
                'server_time' => now()->toIso8601String(),
            ]);
    }
}
