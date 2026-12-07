<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One seat in the public seat APIs. The resource is an array from App\Services\SeatStatus; the reservation inside it
 * is deliberately left out, so no guest name or reservation code reaches the public.
 */
class SeatStatusResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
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
