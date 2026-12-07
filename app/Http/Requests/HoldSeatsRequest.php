<?php

namespace App\Http\Requests;

use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Wizard step "Take a seat" for an Omakase session: which bar seats to hold.
 * Whether the seats are still free is checked again by the controller inside a locked transaction.
 */
class HoldSeatsRequest extends FormRequest
{
    /**
     * Anyone may book, with or without an account.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seats' => ['required', 'array', 'min:1', 'max:'.Reservation::MAX_SEATS[Reservation::SERVICE_OMAKASE]],
            'seats.*' => ['required', 'string', 'distinct', Rule::in(Seat::where('zone', Seat::ZONE_BAR)->pluck('code'))],
        ];
    }

    /**
     * Rules that need the session from the URL: it must still be open and not started yet.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var OmakaseSession $session */
                $session = $this->route('omakaseSession');
                $startsAt = Carbon::parse($session->date->toDateString().' '.$session->start_time);

                if ($session->is_closed) {
                    $validator->errors()->add('seats', 'Sesi ini sudah ditutup. Pilih sesi lain.');
                } elseif ($startsAt->isPast()) {
                    $validator->errors()->add('seats', 'Sesi ini sudah dimulai. Pilih sesi lain.');
                }
            },
        ];
    }

    /**
     * Indonesian error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seats.required' => 'Pilih minimal 1 kursi.',
            'seats.min' => 'Pilih minimal 1 kursi.',
            'seats.max' => 'Omakase maksimal 3 kursi per reservasi.',
            'seats.*.distinct' => 'Kursi yang sama dipilih dua kali.',
            'seats.*.in' => 'Sesi Omakase hanya memakai kursi Brewer Bar B1–B3.',
        ];
    }
}
