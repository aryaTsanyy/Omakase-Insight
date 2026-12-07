<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One reservation in the public API GET /api/reservations/{code} (Cek Reservasi).
 * Deliberately without the guest's name, WhatsApp number or notes: whoever knows the code only sees the booking.
 *
 * @mixin Reservation
 */
class ReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'service_type' => $this->service_type,
            'service_label' => Reservation::SERVICE_LABELS[$this->service_type],
            'date' => $this->date->toDateString(),
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'seats' => $this->seats->sortBy('sort_order')->pluck('code')->values(),
            'guest_count' => $this->guest_count,
            'status' => $this->status,
            'status_label' => Reservation::STATUS_LABELS[$this->status],
            'payment_status' => $this->payment_status,
            'payment_label' => Reservation::PAYMENT_LABELS[$this->payment_status],
            'attendance' => $this->attendance,
            'attendance_label' => Reservation::ATTENDANCE_LABELS[$this->attendance],
            'total_amount' => $this->total_amount,
            'dp_amount' => $this->dp_amount,
            'remaining_amount' => $this->payment_status === 'paid' ? 0 : $this->remainingAmount(),
        ];
    }
}
