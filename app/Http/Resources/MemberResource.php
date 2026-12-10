<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class MemberResource extends JsonResource
{
    /**
     * Only public data: no name, email, WhatsApp number, password state or reservation codes (PRD: API publik).
     *
     * @return array<string, mixed>
     */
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
