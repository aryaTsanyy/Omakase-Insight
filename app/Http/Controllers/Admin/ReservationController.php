<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelReservationRequest;
use App\Http\Requests\Admin\ReservationIndexRequest;
use App\Http\Requests\Admin\SettleReservationRequest;
use App\Http\Requests\Admin\UpdateReservationRequest;
use App\Models\Guest;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Admin reservations (Figma page "Admin": Daftar Reservasi 96:1549, Detail Reservasi 120:2083).
 * Reservations are created by guests in the wizard; the admin reads, marks paid, records attendance and cancels.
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
