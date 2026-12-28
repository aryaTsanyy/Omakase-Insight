<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;

class ReservationController extends Controller
{
    public function show(Reservation $reservation): ReservationResource
    {
        $reservation->expireIfLapsed();

        return new ReservationResource($reservation->load('seats'));
    }
}
