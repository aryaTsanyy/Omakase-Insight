<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelReservationRequest;
use App\Http\Requests\Admin\ReservationIndexRequest;
use App\Http\Requests\Admin\SettleReservationRequest;
use App\Http\Requests\Admin\StoreReservationRequest;
use App\Http\Requests\Admin\UpdateReservationRequest;
use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use App\Services\SeatStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin reservations (Figma page "Admin": Daftar Reservasi 96:1549, Detail Reservasi 120:2083).
 * Guests book in the wizard; the admin reads, marks paid, records attendance, cancels, and adds walk-in or phone
 * reservations ("Tambah reservasi", no Figma frame: it follows the admin form style).
 */
class ReservationController extends Controller
{
    /** Rows per page (the Figma panel fits 7). */
    public const PER_PAGE = 7;

    /**
     * List with filter chips, an 8-day range and optional search.
     */
    public function index(ReservationIndexRequest $request): View
    {
        return view('admin.reservations.index', $this->listData($request) + ['selected' => null]);
    }

    /**
     * "Tambah reservasi": the form, with the bar seats of each upcoming Omakase session (a started session stays
     * open until it ends, for walk-ins). Daily café seats are checked live against /api/cafe/seats.
     */
    public function create(SeatStatus $seatStatus): View
    {
        $now = now();

        $sessions = OmakaseSession::query()
            ->whereDate('date', '>=', $now->toDateString())
            ->whereDate('date', '<=', $now->copy()->addDays(30)->toDateString())
            ->where('is_closed', false)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (OmakaseSession $session): bool => Carbon::parse($session->date->toDateString().' '.$session->start_time)
                ->addMinutes($session->duration_minutes)
                ->isFuture())
            ->take(12)
            ->map(fn (OmakaseSession $session): array => [
                'id' => $session->id,
                'label' => $session->date->locale('id')->translatedFormat('D, j M').' · '.substr($session->start_time, 0, 5),
                'seats' => $seatStatus->forSession($session, allowStarted: true)->pluck('status', 'code'),
            ])
            ->values();

        $start = $now->copy()->setMinute($now->minute < 30 ? 0 : 30);

        return view('admin.reservations.create', [
            'sessions' => $sessions,
            'payments' => StoreReservationRequest::PAYMENTS,
            'cafeDefaults' => ['date' => $now->toDateString(), 'start' => $start->format('H:i'), 'hours' => 1],
            'startTimes' => collect(range(0, 47))->map(fn (int $slot): string => sprintf('%02d:%02d', intdiv($slot, 2), $slot % 2 * 30))->all(),
        ]);
    }

    /**
     * Save a walk-in or phone reservation as confirmed. The seat rows are locked and their status computed again,
     * so the admin and a guest in the wizard can never get the same seat.
     */
    public function store(StoreReservationRequest $request, SeatStatus $seatStatus): RedirectResponse
    {
        $data = $request->validated();
        $codes = $request->seatCodes();

        $reservation = DB::transaction(function () use ($request, $data, $codes, $seatStatus): ?Reservation {
            $seats = Seat::whereIn('code', $codes)->lockForUpdate()->get();

            if (SeatStatus::unavailable($request->seatStatuses($seatStatus), $codes) !== []) {
                return null;
            }

            $guest = Guest::resolveForBooking(null, $data);
            $startsAt = $request->visitStartsAt();
            $isOmakase = $request->isOmakase();
            $total = $isOmakase ? Reservation::OMAKASE_SEAT_PRICE * $seats->count() : 0;
            $isWalkIn = $request->boolean('walk_in');

            $reservation = Reservation::create([
                'guest_id' => $guest->id,
                'service_type' => $isOmakase ? Reservation::SERVICE_OMAKASE : Reservation::SERVICE_DAILY_CAFE,
                'omakase_session_id' => $request->session()?->id,
                'date' => $startsAt->toDateString(),
                'start_time' => $startsAt->format('H:i:s'),
                'end_time' => $request->visitEndsAt()->format('H:i:s'),
                'duration_hours' => $isOmakase ? null : $request->visitHours(),
                'guest_count' => $seats->count(),
                'notes' => $data['notes'] ?? null,
                'status' => Reservation::STATUS_CONFIRMED,
                'payment_status' => match (true) {
                    ! $isOmakase => 'pay_at_venue',
                    $data['payment'] === 'paid' => 'paid',
                    default => 'unpaid',
                },
                'total_amount' => $total,
                'dp_amount' => intdiv($total, 2),
                'attendance' => $isWalkIn ? 'present' : 'pending',
                'checked_in_at' => $isWalkIn ? now() : null,
            ]);

            $reservation->seats()->attach($seats->pluck('id'));

            if ($isOmakase) {
                $reservation->payments()->create([
                    'type' => $data['payment'] === 'paid' ? 'settlement' : 'dp',
                    'method' => 'on_site',
                    'amount' => $data['payment'] === 'paid' ? $total : $reservation->dp_amount,
                    'status' => 'success',
                    'reference' => 'ADM-'.Str::upper(Str::random(8)),
                    'paid_at' => now(),
                ]);
            }

            return $reservation;
        });

        if ($reservation === null) {
            return back()->withInput()->withErrors(['seats' => 'Kursi baru saja dipesan tamu lain. Pilih kursi lain.']);
        }

        return redirect()
            ->route('admin.reservations.show', $reservation->code)
            ->with('success', 'Reservasi '.$reservation->code.' untuk '.$reservation->guest->name.' tersimpan dan terkonfirmasi.');
    }

    /**
     * Same list with the detail drawer of one reservation open.
     */
    public function show(ReservationIndexRequest $request, Reservation $reservation): View
    {
        $reservation->expireIfLapsed();
        $reservation->load(['guest', 'seats', 'omakaseSession']);

        return view('admin.reservations.index', $this->listData($request) + ['selected' => $reservation]);
    }

    /**
     * "Simpan perubahan": attendance from the segmented control.
     */
    public function update(UpdateReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->setAttendance($request->validated('attendance'));

        return $this->backToDetail($reservation, 'Kehadiran '.$reservation->guest?->name.' disimpan: '.Reservation::ATTENDANCE_LABELS[$reservation->attendance].'.');
    }

    /**
     * "Tandai lunas di tempat".
     */
    public function settle(SettleReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->markPaidOnSite();

        return $this->backToDetail($reservation, 'Reservasi '.$reservation->code.' ditandai lunas.');
    }

    /**
     * "Batalkan reservasi": the seats are released at once; a paid DP is refunded manually via WhatsApp.
     */
    public function cancel(CancelReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $refund = $reservation->paidAmount();
        $reservation->cancelByAdmin();

        $message = 'Reservasi '.$reservation->code.' dibatalkan dan kursinya dilepas.';
        if ($refund > 0) {
            $message .= ' Kembalikan Rp '.number_format($refund, 0, ',', '.').' ke tamu lewat WhatsApp (refund manual).';
        }

        return $this->backToDetail($reservation, $message);
    }

    /**
     * Rows, range and counts for the list view.
     *
     * @return array<string, mixed>
     */
    private function listData(ReservationIndexRequest $request): array
    {
        $filter = $request->filter();
        $from = $request->from();
        $to = $from->copy()->addDays(7);
        $search = $request->search();

        $reservations = Reservation::query()
            ->with(['guest', 'seats'])
            ->when($search, fn (Builder $query) => $this->search($query, $search))
            ->unless($search, fn (Builder $query) => $query->whereBetween('date', [$from->toDateString(), $to->toDateString()]))
            // Lapsed holds never became a reservation, so they are left out.
            ->where(fn (Builder $query) => $query
                ->whereIn('status', [Reservation::STATUS_CONFIRMED, Reservation::STATUS_CANCELLED])
                ->orWhere(fn (Builder $query) => $query->where('status', Reservation::STATUS_HOLD)->where('hold_expires_at', '>', now())))
            ->when($filter === 'lunas', fn (Builder $query) => $query->where('status', Reservation::STATUS_CONFIRMED)->where('payment_status', 'paid'))
            ->when($filter === 'belum-lunas', fn (Builder $query) => $query->where('status', Reservation::STATUS_CONFIRMED)->where('payment_status', '!=', 'paid'))
            ->when($filter === 'menunggu', fn (Builder $query) => $query->where('status', Reservation::STATUS_HOLD))
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'reservations' => $reservations,
            'filters' => ReservationIndexRequest::FILTERS,
            'filter' => $filter,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'keep' => $request->keep(),
        ];
    }

    /**
     * Search by reservation code, guest name or WhatsApp number (any date).
     *
     * @param  Builder<Reservation>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $digits = Guest::normalizePhone($search);

        $query->where(function (Builder $query) use ($search, $digits): void {
            $query->where('code', 'like', '%'.strtoupper($search).'%')
                ->orWhereHas('guest', function (Builder $guest) use ($search, $digits): void {
                    $guest->where('name', 'like', '%'.$search.'%');

                    if (strlen($digits) >= 4) {
                        $guest->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                });
        });
    }

    /**
     * Back to the drawer of this reservation, keeping the list filter the admin came from.
     */
    private function backToDetail(Reservation $reservation, string $message): RedirectResponse
    {
        $keep = array_filter(request()->only(['filter', 'from', 'q', 'page']), 'filled');

        return redirect()
            ->route('admin.reservations.show', ['reservation' => $reservation->code] + $keep)
            ->with('success', $message);
    }
}
