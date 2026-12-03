<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\OmakaseSession;
use App\Models\Reservation;
use App\Models\Seat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ReservationSeeder extends Seeder
{
    /**
     * Seed a mix of reservations: past Omakase visits (present, fully paid) including four by the sample member
     * so reviews can be tested, upcoming Omakase bookings (paid DP, hold, cancelled) and Daily café bookings.
     */
    public function run(): void
    {
        $guests = Guest::all()->keyBy('name');
        $seats = Seat::all()->keyBy('code');
        $member = Guest::whereHas('user', fn ($query) => $query->where('email', 'member@omakase.test'))->firstOrFail();

        $pastSaturday = OmakaseSessionSeeder::pastSaturday();
        $nextSaturday = $pastSaturday->copy()->addWeek();

        // Past visits of the sample member: all attended, so the member can write reviews.
        foreach ([[$pastSaturday, '10:00:00', 'B1'], [$pastSaturday, '12:30:00', 'B2'], [$pastSaturday, '15:00:00', 'B1'], [$pastSaturday->copy()->addDay(), '10:00:00', 'B3']] as [$date, $time, $seat]) {
            $this->omakase($member, $this->session($date, $time), [$seats[$seat]], 'paid', 'present');
        }

        // Past visit of a walk-in guest.
        $this->omakase($guests['Nadia Putri'], $this->session($pastSaturday, '10:00:00'), [$seats['B2']], 'paid', 'present');

        // Upcoming Omakase: DP paid (belum lunas), fully paid, a hold waiting for payment, and a cancellation.
        $this->omakase($guests['Bima Saputra'], $this->session($nextSaturday, '12:30:00'), [$seats['B1'], $seats['B2']], 'dp');
        $this->omakase($guests['Alya Nurhaliza'], $this->session($nextSaturday, '10:00:00'), [$seats['B2']], 'paid');
        $this->omakase($guests['Kirana Dewi'], $this->session($nextSaturday, '15:00:00'), [$seats['B1']], 'hold');
        $this->omakase($guests['Farid Hakim'], $this->session($nextSaturday->copy()->addDay(), '12:30:00'), [$seats['B3']], 'cancelled');
        $this->omakase($member, $this->session($nextSaturday->copy()->addWeek(), '10:00:00'), [$seats['B1']], 'dp');

        // Daily café: confirmed right away, paid at the venue, no payment rows.
        $nextMonday = Carbon::today()->next(Carbon::MONDAY);
        $this->dailyCafe($guests['Rara Anggraini'], $nextMonday, '13:00:00', 2, [$seats['T2']]);
        $this->dailyCafe($guests['Dika Pratama'], $nextMonday, '14:30:00', 1, [$seats['T4']]);
        $this->dailyCafe($member, $nextMonday->copy()->addDay(), '09:00:00', 3, [$seats['T1'], $seats['T3']]);
    }

    /**
     * Find a seeded Omakase session by date and start time.
     */
    private function session(Carbon $date, string $startTime): OmakaseSession
    {
        return OmakaseSession::whereDate('date', $date)->where('start_time', $startTime)->firstOrFail();
    }

    /**
     * Create an Omakase reservation with its seats and payments.
     *
     * @param  list<Seat>  $seats
     * @param  'paid'|'dp'|'hold'|'cancelled'  $state
     * @param  'pending'|'present'  $attendance
     */
    private function omakase(Guest $guest, OmakaseSession $session, array $seats, string $state, string $attendance = 'pending'): void
    {
        $start = $session->date->copy()->setTimeFromTimeString($session->start_time);
        $total = Reservation::OMAKASE_SEAT_PRICE * count($seats);
        $deposit = intdiv($total, 2);

        $reservation = Reservation::create([
            'guest_id' => $guest->id,
            'service_type' => Reservation::SERVICE_OMAKASE,
            'omakase_session_id' => $session->id,
            'date' => $session->date->toDateString(),
            'start_time' => $start->format('H:i:s'),
            'end_time' => $start->copy()->addMinutes($session->duration_minutes)->format('H:i:s'),
            'guest_count' => count($seats),
            'agreed_rules_at' => $start->copy()->subDays(3),
            'status' => match ($state) {
                'hold' => Reservation::STATUS_HOLD,
                'cancelled' => Reservation::STATUS_CANCELLED,
                default => Reservation::STATUS_CONFIRMED,
            },
            'hold_expires_at' => $state === 'hold' ? now()->addMinutes(Reservation::HOLD_MINUTES) : null,
            'payment_status' => $state === 'paid' ? 'paid' : 'unpaid',
            'total_amount' => $total,
            'dp_amount' => $deposit,
            'attendance' => $attendance,
            'checked_in_at' => $attendance === 'present' ? $start : null,
            'cancelled_at' => $state === 'cancelled' ? now()->subDay() : null,
            'cancelled_by' => $state === 'cancelled' ? 'guest' : null,
        ]);

        $reservation->seats()->attach(collect($seats)->pluck('id'));

        if (in_array($state, ['paid', 'dp', 'cancelled'], true)) {
            $reservation->payments()->create([
                'type' => 'dp',
                'method' => 'qris_simulated',
                'amount' => $deposit,
                'status' => 'success',
                'paid_at' => $start->copy()->subDays(3),
            ]);
        }

        if ($state === 'paid') {
            $reservation->payments()->create([
                'type' => 'settlement',
                'method' => 'on_site',
                'amount' => $total - $deposit,
                'status' => 'success',
                'paid_at' => $attendance === 'present' ? $start : now(),
            ]);
        }
    }

    /**
     * Create a Daily café reservation: confirmed immediately and paid at the venue.
     *
     * @param  list<Seat>  $seats
     */
    private function dailyCafe(Guest $guest, Carbon $date, string $startTime, int $hours, array $seats): void
    {
        $start = $date->copy()->setTimeFromTimeString($startTime);

        $reservation = Reservation::create([
            'guest_id' => $guest->id,
            'service_type' => Reservation::SERVICE_DAILY_CAFE,
            'date' => $date->toDateString(),
            'start_time' => $start->format('H:i:s'),
            'end_time' => $start->copy()->addHours($hours)->format('H:i:s'),
            'duration_hours' => $hours,
            'guest_count' => count($seats),
            'agreed_rules_at' => now(),
            'status' => Reservation::STATUS_CONFIRMED,
            'payment_status' => 'pay_at_venue',
        ]);

        $reservation->seats()->attach(collect($seats)->pluck('id'));
    }
}
