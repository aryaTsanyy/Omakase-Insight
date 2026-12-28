<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    // Tanpa data pribadi, karena API ini publik.
    public function toArray(Request $request): array
    {
        return [
            'member_number' => $this->member_number,
            'tier' => $this->tier,
            'member_since' => $this->created_at?->toDateString(),
            'present_visits' => (int) $this->present_visits_count,
        ];
    }
}
