<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class OmakaseSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $activeCount = (int) ($this->active_reservations_count ?? 0);
        $capacity = (int) ($this->capacity ?? 3);

        return [
            'id' => $this->id,
            'date' => Carbon::parse($this->date)->toDateString(),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'duration_minutes' => (int) ($this->duration_minutes ?? 75),
            'brewer_name' => $this->brewer_name,
            'shared_topic' => $this->shared_topic,
            'capacity' => $capacity,
            'seats_available' => $this->is_closed ? 0 : max(0, $capacity - $activeCount),
            'is_closed' => (bool) $this->is_closed,
            'closed_reason' => $this->is_closed ? $this->closed_reason : null,
        ];
    }
}