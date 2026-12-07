<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;

/**
 * Public reservation lookup by code (Cek Reservasi). Unknown code: 404 {"message": "Data tidak ditemukan."}.
 */
class ReservationController extends Controller
{
    /**
     * GET /api/reservations/{code}
     */
    public function show(Reservation $reservation): ReservationResource
    {
        $reservation->expireIfLapsed();

        return new ReservationResource($reservation->load('seats'));
    }
}
