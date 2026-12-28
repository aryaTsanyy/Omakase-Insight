<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberHistoryRequest;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Member Pass (Figma "1 · Login dan Member Pass": Front 45:671, Back 45:857, Cancel Dialog 50:840, kosong 232:2054,
 * Riwayat lengkap 232:1998). Reservations come through the member's guest record; cancelling uses the same route and
 * rules as Cek Reservasi.
 */
class MemberPassController extends Controller
{
    /** Rows on the back of the pass before "Lihat semua riwayat". */
    public const HISTORY_PREVIEW = 2;

    /** Rows per page of the full history. */
    public const PER_PAGE = 10;

    /**
     * The pass: member card in front, upcoming reservations and latest visits on the back.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $member = $request->user();

        if ($member->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $upcoming = $member->reservations()
            ->with(['seats', 'omakaseSession'])
            ->where('reservations.status', Reservation::STATUS_CONFIRMED)
            ->where('attendance', 'pending')
            ->where(fn (Builder $query) => $query
                ->whereDate('date', '>', today())
                ->orWhere(fn (Builder $query) => $query->whereDate('date', today())->where('end_time', '>', now()->format('H:i:s'))))
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        $visits = $member->reservations()
            ->with('omakaseSession')
            ->where('attendance', 'present')
            ->orderByDesc('date')
            ->orderByDesc('start_time');

        return view('site.member.pass', [
            'member' => $member,
            'upcoming' => $upcoming,
            'visitCount' => (clone $visits)->count(),
            'visits' => $visits->limit(self::HISTORY_PREVIEW)->get(),
        ]);
    }

    /**
     * "Riwayat kunjungan": every reservation of the member, filtered per service.
     */
    public function history(MemberHistoryRequest $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $service = $request->service();

        $reservations = $request->user()->reservations()
            ->with(['seats', 'review'])
            ->whereIn('reservations.status', [Reservation::STATUS_CONFIRMED, Reservation::STATUS_CANCELLED])
            ->when($service, fn (Builder $query) => $query->where('service_type', $service))
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('site.member.history', [
            'reservations' => $reservations,
            'service' => $service,
        ]);
    }
}
