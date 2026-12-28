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

class AdminDashboard
{
    public function __construct(private SeatStatus $seatStatus) {}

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
            'income' => (int) $omakase->sum->paidAmount(),
            'dp' => (int) $omakase->sum('dp_amount'),
            'remaining' => (int) $omakase->where('payment_status', '!=', 'paid')->sum->remainingAmount(),
            'potential' => (int) $omakase->sum('total_amount'),
            'seats_taken' => (int) $omakase->sum('seats_count'),
            'seats_capacity' => (int) $sessions->sum('capacity'),
            'present' => $reservations->where('attendance', 'present')->count(),
            'has_session' => $sessions->isNotEmpty(),
        ];
    }

    public function nextSession(): ?array
    {
        $session = SeatStatus::currentOrNextSession();

        if ($session === null) {
            return null;
        }

        return [
            'session' => $session,
            'starts_at' => $session->startsAt(),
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

    public function unpaid(): array
    {
        $reservations = Reservation::query()->unpaidInvoices()->get();

        return [
            'count' => $reservations->count(),
            'amount' => (int) $reservations->sum->remainingAmount(),
        ];
    }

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

    public function activity(int $limit = 4): Collection
    {
        $firstName = fn (Reservation $reservation): string => $reservation->guest?->firstName() ?? 'Tamu';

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
                    .' masuk '.Reservation::rupiah($payment->amount),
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

    public function seatComposition(?OmakaseSession $session): array
    {
        $seats = $this->seatStatus->forRoomMap($session);
        $booked = $seats->where('status', SeatStatus::BOOKED)->count();
        $held = $seats->where('status', SeatStatus::HELD)->count();

        return [
            'total' => $seats->count(),
            'booked' => $booked,
            'held' => $held,
            'empty' => $seats->count() - $booked - $held,
        ];
    }

    public function incomeLastDays(int $days = 7): array
    {
        $start = today()->subDays($days - 1);

        $reservations = Reservation::query()
            ->where('service_type', Reservation::SERVICE_OMAKASE)
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->whereDate('date', '>=', $start->copy()->subDays($days))
            ->whereDate('date', '<=', today())
            ->get();
        [$current, $previous] = $reservations->partition(fn (Reservation $reservation): bool => $reservation->date->gte($start));

        $byDate = $current->groupBy(fn (Reservation $reservation): string => $reservation->date->toDateString());
        $sessionDates = OmakaseSession::query()
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', today())
            ->where('is_closed', false)
            ->pluck('date')
            ->map(fn (Carbon $date): string => $date->toDateString());

        $perDay = collect(range(0, $days - 1))->map(function (int $offset) use ($start, $byDate, $sessionDates): array {
            $date = $start->copy()->addDays($offset);
            $booked = $byDate->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'amount' => (int) $booked->sum->paidAmount(),
                'dp' => (int) $booked->sum('dp_amount'),
                'reservations' => $booked->count(),
                'has_session' => $booked->isNotEmpty() || $sessionDates->contains($date->toDateString()),
            ];
        });
        $sessionDays = $perDay->where('has_session', true);

        return [
            'days' => $perDay,
            'total' => (int) $perDay->sum('amount'),
            'average' => (int) round($sessionDays->avg('amount') ?? 0),
            'session_days' => $sessionDays->count(),
            'previous' => (int) $previous->sum->paidAmount(),
        ];
    }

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
}
