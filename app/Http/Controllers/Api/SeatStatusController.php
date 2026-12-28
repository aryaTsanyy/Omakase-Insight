<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CafeSeatStatusRequest;
use App\Http\Resources\SeatStatusResource;
use App\Models\OmakaseSession;
use App\Services\SeatStatus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SeatStatusController extends Controller
{
    // server_time dipakai browser untuk hitung mundur hold, tanpa bergantung pada jam laptop tamu.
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

    public function cafe(CafeSeatStatusRequest $request, SeatStatus $seatStatus): AnonymousResourceCollection
    {
        $startsAt = $request->visitStartsAt();

        return SeatStatusResource::collection($seatStatus->forCafe($startsAt, $startsAt->format('H:i'), $request->visitHours()))
            ->additional([
                'visit' => [
                    'date' => $startsAt->toDateString(),
                    'start_time' => $startsAt->format('H:i'),
                    'end_time' => $request->visitEndsAt()->format('H:i'),
                    'hours' => $request->visitHours(),
                    'is_open' => SeatStatus::isCafeOpen($startsAt, $request->visitEndsAt()),
                ],
                'server_time' => now()->toIso8601String(),
            ]);
    }
}
