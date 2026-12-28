<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CafeHourResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isClosed = (bool) data_get($this->resource, 'is_closed', false);
        $openTime = data_get($this->resource, 'open_time');
        $closeTime = data_get($this->resource, 'close_time');

        return [
            'date' => data_get($this->resource, 'date'),
            'day_of_week' => data_get($this->resource, 'day_of_week'),
            'open_time' => $isClosed || ! $openTime ? null : substr((string) $openTime, 0, 5),
            'close_time' => $isClosed || ! $closeTime ? null : substr((string) $closeTime, 0, 5),
            'is_closed' => $isClosed,
            'preset' => data_get($this->resource, 'preset'),
        ];
    }
}