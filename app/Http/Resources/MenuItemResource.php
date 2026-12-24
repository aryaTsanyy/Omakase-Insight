<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'name' => $this->name,
            'brew_method' => $this->brew_method,
            'bean_origin' => $this->bean_origin,
            'tasting_notes' => $this->tasting_notes,
            'description' => $this->description,
            'price' => $this->price,
            'sort_order' => $this->sort_order,
            'is_visible' => (bool) $this->is_visible,
        ];
    }
}
