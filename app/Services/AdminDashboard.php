<?php

namespace App\Services;

use App\Models\CafeHour;
use App\Models\CafeHourOverride;
use App\Models\OmakaseSession;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Numbers for the admin dashboard (Figma "Admin / 01b Dashboard (Room Map)" 94:1399), all read from the database.
 * Money is simulated: the DP is the QRIS simulation, the rest is paid at the venue.
 */
class AdminDashboard
{
    public function __construct(private SeatStatus $seatStatus) {}

    /**
     * "Ringkasan hari ini": today's confirmed reservations, Omakase money and seats, and check-ins.
     *
     * @return array{reservations: int, omakase: int, cafe: int, dp: int, remaining: int, potential: int, seats_taken: int, seats_capacity: int, present: int, has_session: bool}
     */
    public function today(): array
    {
        $reservations = Reservation::query()
            ->whereDate('date', today())
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->withCount('seats')
            ->get();

        $omakase = $reservations->where('service_type', Reservation::SERVICE_OMAKASE);
        $sessions = OmakaseSession::query()->whereDate('date', today())->where('is_closed', false)->get();

        return [
            'reservations' => $reservations->count(),
            'omakase' => $omakase->count(),
            'cafe' => $reservations->count() - $omakase->count(),
            'dp' => (int) $omakase->sum('dp_amount'),
            'remaining' => (int) $omakase->where('payment_status', '!=', 'paid')->sum(fn (Reservation $reservation): int => $reservation->remainingAmount()),
            'potential' => (int) $omakase->sum('total_amount'),
            'seats_taken' => (int) $omakase->sum('seats_count'),
            'seats_capacity' => (int) $sessions->sum('capacity'),
            'present' => $reservations->where('attendance', 'present')->count(),
            'has_session' => $sessions->isNotEmpty(),
        ];
    }

    /**
     * Status pill "Sesi terdekat": the session the Room Map follows and how many of its seats are taken.
     *
     * @return array{session: OmakaseSession, starts_at: Carbon, taken: int, slots: list<string>}|null
     */
    public function nextSession(): ?array
    {
        $session = SeatStatus::currentOrNextSession();

        if ($session === null) {
            return null;
        }

        return [
            'session' => $session,
            'starts_at' => Carbon::parse($session->date->toDateString().' '.$session->start_time),
            'taken' => $session->capacity - $session->seatsLeft(),
            'slots' => OmakaseSession::query()
                ->whereDate('date', $session->date)
                ->where('is_closed', false)
                ->orderBy('start_time')
                ->pluck('start_time')
                ->map(fn (string $time): string => substr($time, 0, 5))
                ->all(),
        ];
    }

    /**
     * Status pill "Invoice belum lunas": confirmed Omakase reservations from today on that still owe the rest.
     *
     * @return array{count: int, amount: int}
     */
    public function unpaid(): array
    {
        $reservations = $this->unpaidQuery()->get();

        return [
            'count' => $reservations->count(),
            'amount' => (int) $reservations->sum(fn (Reservation $reservation): int => $reservation->remainingAmount()),
        ];
    }

    /**
     * "Reservasi terdekat": confirmed reservations that have not ended yet, soonest first.
     *
     * @return Collection<int, Reservation>
     */
    public function upcoming(int $limit = 5): Collection
    {
        $now = now();

        return Reservation::query()
            ->with(['guest', 'seats'])
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->where(fn (Builder $query) => $query
                ->whereDate('date', '>', $now->toDateString())
                ->orWhere(fn (Builder $query) => $query->whereDate('date', $now->toDateString())->where('end_time', '>', $now->format('H:i:s'))))
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * "Aktivitas terbaru": DP received, check-ins, new reservations and cancellations, newest first.
     *
     * @return Collection<int, array{at: Carbon, text: string}>
     */
    public function activity(int $limit = 4): Collection
    {
        $firstName = fn (Reservation $reservation): string => $reservation->guest ? Str::before(trim($reservation->guest->name), ' ') : 'Tamu';

        $payments = Payment::query()
            ->with('reservation.guest', 'reservation.seats')
            ->where('status', 'success')
            ->where('paid_at', '<=', now())
            ->latest('paid_at')
            ->limit($limit)
            ->get()
            ->map(fn (Payment $payment): array => [
                'at' => $payment->paid_at,
                'text' => ($payment->type === 'dp' ? 'DP ' : 'Pelunasan ')
                    .trim($payment->reservation->seatCodes().' · '.$firstName($payment->reservation), ' ·')
                    .' masuk '.$this->rupiah($payment->amount),
            ]);

        $checkIns = Reservation::query()
            ->with(['guest', 'seats'])
            ->where('checked_in_at', '<=', now())
            ->latest('checked_in_at')
            ->limit($limit)
            ->get()
            ->map(fn (Reservation $reservation): array => [
                'at' => $reservation->checked_in_at,
                'text' => $firstName($reservation).' check-in'.($reservation->seats->isNotEmpty() ? ', '.$reservation->seatCodes() : ''),
            ]);

        $booked = Reservation::query()
            ->with(['guest'])
            ->where('status', '!=', Reservation::STATUS_EXPIRED)
            ->where(fn (Builder $query) => $query->where('status', '!=', Reservation::STATUS_HOLD)->orWhere('hold_expires_at', '>', now()))
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Reservation $reservation): array => [
                'at' => $reservation->created_at,
                'text' => 'Reservasi baru '.$reservation->code.' · '.$firstName($reservation),
            ]);

        $cancelled = Reservation::query()
            ->with(['guest'])
            ->where('cancelled_at', '<=', now())
            ->latest('cancelled_at')
            ->limit($limit)
            ->get()
            ->map(fn (Reservation $reservation): array => [
                'at' => $reservation->cancelled_at,
                'text' => $reservation->code.' dibatalkan '.($reservation->cancelled_by === 'guest' ? 'oleh tamu' : 'oleh admin'),
            ]);

        return $payments->concat($checkIns)->concat($booked)->concat($cancelled)
            ->sortByDesc(fn (array $item): int => $item['at']->getTimestamp())
            ->take($limit)
            ->values();
    }

    /**
     * "Komposisi kursi": the same 8 seats as the Room Map (B1–B3 of the map session, T1–T5 from now for one hour).
     *
     * @return array{total: int, booked: int, held: int, empty: int}
     */
    public function seatComposition(?OmakaseSession $session): array
    {
        $now = now();
        $seats = ($session ? $this->seatStatus->forSession($session) : collect())
            ->concat($this->seatStatus->forCafe($now->toDateString(), $now->format('H:i:s'), 1));

        $booked = $seats->where('status', SeatStatus::BOOKED)->count();
        $held = $seats->where('status', SeatStatus::HELD)->count();

        return [
            'total' => $seats->count(),
            'booked' => $booked,
            'held' => $held,
            'empty' => $seats->count() - $booked - $held,
        ];
    }

    /**
     * "Omzet DP akhir pekan": DP of confirmed Omakase reservations on the last session days up to today.
     *
     * @return Collection<int, array{date: Carbon, amount: int}>
     */
    public function dpPerSessionDay(int $days = 6): Collection
    {
        $dates = OmakaseSession::query()
            ->whereDate('date', '<=', today())
            ->orderByDesc('date')
            ->pluck('date')
            ->map(fn (Carbon $date): string => $date->toDateString())
            ->unique()
            ->take($days)
            ->reverse()
            ->values();

        $amounts = Reservation::query()
            ->where('service_type', Reservation::SERVICE_OMAKASE)
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->whereBetween('date', [$dates->first() ?? today()->toDateString(), ($dates->last() ?? today()->toDateString()).' 23:59:59'])
            ->get(['date', 'dp_amount'])
            ->groupBy(fn (Reservation $reservation): string => $reservation->date->toDateString())
            ->map(fn (Collection $group): int => (int) $group->sum('dp_amount'));

        return $dates->map(fn (string $date): array => [
            'date' => Carbon::parse($date),
            'amount' => $amounts->get($date, 0),
        ]);
    }

    /**
     * Pill "Pengingat" (Figma 01f 172:6171): things the owner should act on. Tomorrow's café hours when they still
     * follow the standard week (no override set), and the default admin PIN 000000 when it was never changed.
     *
     * @return list<array{key: string, title: string, text: string, action: string|null, url: string|null}>
     */
    public function reminders(User $admin): array
    {
        $reminders = [];
        $tomorrow = today()->addDay();

        if (! CafeHourOverride::query()->whereDate('date', $tomorrow)->exists()) {
            $hours = CafeHour::forDate($tomorrow)
                ->reject(fn ($range): bool => $range->is_closed || $range->open_time === null)
                ->map(fn ($range): string => substr($range->open_time, 0, 5).'–'.substr($range->close_time, 0, 5))
                ->implode(', ');

            $reminders[] = [
                'key' => 'cafe-'.$tomorrow->toDateString(),
                'title' => 'Atur jam Café besok',
                'text' => $tomorrow->locale('id')->translatedFormat('D j M').' masih memakai jam standar '
                    .($hours ?: 'tutup').'. Ubah bila Anda buka lebih awal atau tutup lebih cepat.',
                'action' => 'Atur jam besok',
                'url' => route('admin.schedule.index', ['week' => $tomorrow->copy()->startOfWeek()->toDateString()]),
            ];
        }

        if ($admin->pin !== null && Hash::check('000000', $admin->pin)) {
            $reminders[] = [
                'key' => 'default-pin',
                'title' => 'Anda masih memakai PIN bawaan',
                'text' => 'Ganti PIN 000000 supaya dashboard di tablet toko lebih aman.',
                'action' => 'Ganti PIN',
                'url' => route('admin.pin.edit'),
            ];
        }

        return $reminders;
    }

    /**
     * Confirmed Omakase reservations from today on that are not settled yet.
     *
     * @return Builder<Reservation>
     */
    private function unpaidQuery(): Builder
    {
        return Reservation::query()
            ->where('service_type', Reservation::SERVICE_OMAKASE)
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->where('payment_status', '!=', 'paid')
            ->whereDate('date', '>=', today());
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
