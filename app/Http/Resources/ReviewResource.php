<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Review */
class ReviewResource extends JsonResource
{
    /**
     * Hanya data publik: tanpa email, nomor WhatsApp, atau kode reservasi.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'reviewer' => $this->display_name,
            'service' => $this->service_label,
            'visit_date' => $this->visit_date?->toDateString(),
            'reply' => $this->reply,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
        ];
    }
}
