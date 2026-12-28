<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Data reservasi sengaja tidak ikut, karena API ini publik.
class SeatStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this['code'],
            'zone' => $this['zone'],
            'status' => $this['status'],
            'held_until' => $this['held_until']?->toIso8601String(),
        ];
    }
}
