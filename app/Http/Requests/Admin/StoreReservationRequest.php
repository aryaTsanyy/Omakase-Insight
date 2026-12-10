<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ValidatesCafeVisit;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Services\SeatStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * "Tambah reservasi" by the admin (walk-in or by phone): an Omakase session or a Daily café visit, seats, guest data,
 * how it was paid, and whether the guest is already here. Unlike the wizard, a session or café slot that has just
 * started is still allowed (walk-in), and nothing is held: the controller checks the seats again inside a lock.
 */
class StoreReservationRequest extends FormRequest
{
    use ValidatesCafeVisit;

    /** Payment of an Omakase reservation made by the admin: paid in full at the venue, or only the DP received. */
    public const PAYMENTS = [
        'paid' => 'Lunas di tempat',
        'dp' => 'DP diterima, sisa di tempat',
    ];

    /**
     * The routes already require auth + admin + pin.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remove spaces and dashes from the WhatsApp number before checking its format.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => preg_replace('/[\s\-().]/', '', (string) $this->input('phone'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isOmakase = $this->input('service_type') === Reservation::SERVICE_OMAKASE;
        $zone = $isOmakase ? Seat::ZONE_BAR : Seat::ZONE_TABLE;
        $service = $isOmakase ? Reservation::SERVICE_OMAKASE : Reservation::SERVICE_DAILY_CAFE;

        $rules = [
            'service_type' => ['required', Rule::in([Reservation::SERVICE_OMAKASE, Reservation::SERVICE_DAILY_CAFE])],
            'seats' => ['required', 'array', 'min:1', 'max:'.Reservation::MAX_SEATS[$service]],
            'seats.*' => ['required', 'string', 'distinct', Rule::in(Seat::where('zone', $zone)->pluck('code'))],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(\+62|0)8\d{8,11}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'walk_in' => ['boolean'],
        ];

        if ($isOmakase) {
            return $rules + [
                'omakase_session_id' => ['required', 'integer', Rule::exists('omakase_sessions', 'id')],
                'payment' => ['required', Rule::in(array_keys(self::PAYMENTS))],
            ];
        }

        $rules += $this->cafeVisitRules(withSeats: false);

        return $rules;
    }

    /**
     * The session or café slot must still be open (a walk-in may join one that started within its time), and the
     * seats must be free. "Tamu sudah datang" only makes sense for a visit today.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['service_type', 'omakase_session_id', 'date', 'start', 'hours'])) {
                    return;
                }

                $this->isOmakase() ? $this->validateSession($validator) : $this->validateCafeSlot($validator);

                if ($validator->errors()->isEmpty() && $this->boolean('walk_in') && ! $this->visitStartsAt()->isToday()) {
                    $validator->errors()->add('walk_in', 'Tandai "sudah datang" hanya untuk kunjungan hari ini.');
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
        return $this->cafeVisitMessages() + [
            'service_type.required' => 'Pilih layanan: Omakase atau Daily café.',
            'service_type.in' => 'Pilih layanan: Omakase atau Daily café.',
            'omakase_session_id.required' => 'Pilih sesi Omakase.',
            'omakase_session_id.exists' => 'Sesi Omakase tidak ditemukan.',
            'seats.max' => $this->isOmakase() ? 'Omakase maksimal 3 kursi per reservasi.' : 'Daily café maksimal 5 kursi per reservasi.',
            'seats.*.in' => $this->isOmakase() ? 'Omakase hanya memakai kursi bar B1–B3.' : 'Daily café hanya memakai meja bersama T1–T5.',
            'name.required' => 'Nama tamu wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali +62 atau 08 dan berisi 10–13 digit.',
            'email.email' => 'Format email tidak valid.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
            'payment.required' => 'Pilih status pembayaran.',
            'payment.in' => 'Pilih status pembayaran.',
        ];
    }

    public function isOmakase(): bool
    {
        return $this->input('service_type') === Reservation::SERVICE_OMAKASE;
    }

    /**
     * The chosen Omakase session (only after validation passed).
     */
    public function session(): ?OmakaseSession
    {
        return $this->isOmakase() ? OmakaseSession::find($this->input('omakase_session_id')) : null;
    }

    /**
     * Start of the visit: the session start for Omakase, date + start for Daily café.
     */
    public function visitStartsAt(): Carbon
    {
        $session = $this->session();

        return $session
            ? Carbon::parse($session->date->toDateString().' '.$session->start_time)
            : Carbon::parse($this->input('date').' '.$this->input('start'));
    }

    /**
     * End of the visit: session start + duration for Omakase, start + hours for Daily café.
     */
    public function visitEndsAt(): Carbon
    {
        $session = $this->session();

        return $session
            ? $this->visitStartsAt()->addMinutes($session->duration_minutes)
            : $this->visitStartsAt()->addHours($this->visitHours());
    }

    /**
     * Seat status for the chosen visit, with a started (not ended) visit still open for a walk-in.
     *
     * @return Collection<int, array{code: string, zone: string, status: string, held_until: Carbon|null, reservation: Reservation|null}>
     */
    public function seatStatuses(SeatStatus $seatStatus): Collection
    {
        $session = $this->session();

        return $session
            ? $seatStatus->forSession($session, allowStarted: true)
            : $seatStatus->forCafe($this->visitStartsAt(), $this->visitStartsAt()->format('H:i'), $this->visitHours(), allowStarted: true);
    }

    private function validateSession(Validator $validator): void
    {
        $session = $this->session();

        if ($session->is_closed) {
            $validator->errors()->add('omakase_session_id', 'Sesi ini ditutup. Pilih sesi lain.');

            return;
        }

        if ($this->visitEndsAt()->isPast()) {
            $validator->errors()->add('omakase_session_id', 'Sesi ini sudah selesai. Pilih sesi lain.');

            return;
        }

        $this->validateSeats($validator);
    }

    private function validateCafeSlot(Validator $validator): void
    {
        // A walk-in may take the slot that is running now (started less than 30 minutes ago).
        if ($this->visitStartsAt()->lte(now()->subMinutes(30))) {
            $validator->errors()->add('start', 'Jam mulai ini sudah lewat. Pilih jam sekarang atau sesudahnya.');

            return;
        }

        if (! SeatStatus::isCafeOpen($this->visitStartsAt(), $this->visitEndsAt())) {
            $validator->errors()->add('start', 'Café tutup di sebagian jam itu. Pilih jam mulai atau durasi lain di dalam jam buka.');

            return;
        }

        $this->validateSeats($validator);
    }

    private function validateSeats(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['seats', 'seats.*'])) {
            return;
        }

        $taken = SeatStatus::unavailable($this->seatStatuses(app(SeatStatus::class)), $this->seatCodes());

        if ($taken !== []) {
            $validator->errors()->add('seats', 'Kursi '.implode(', ', $taken).' sudah terisi. Pilih kursi lain.');
        }
    }
}
