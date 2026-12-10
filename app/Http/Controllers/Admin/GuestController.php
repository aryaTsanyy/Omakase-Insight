<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GuestIndexRequest;
use App\Http\Requests\Admin\GuestNotesRequest;
use App\Http\Requests\Admin\MakeMemberRequest;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Data Tamu (Figma page "Admin": 10 Data Tamu 128:3332, 10b Jadikan member 154:4221, 10c Member dibuat 154:4378,
 * 10d kosong 157:5160). Guests come from the reservation wizard; the admin reads them, edits the notes
 * and turns a guest with a present visit into a member account ("Jadikan member").
 */
class GuestController extends Controller
{
    /** Rows per page (the Figma panel fits 6). */
    public const PER_PAGE = 6;

    /**
     * List with filter chips and search; the detail panel shows the first guest of the page.
     */
    public function index(GuestIndexRequest $request): View
    {
        $data = $this->listData($request);
        $first = $data['guests']->first();

        return view('admin.guests.index', $data + [
            'selected' => $first ? $this->loadDetail($first) : null,
        ]);
    }

    /**
     * Same list with one guest open in the detail panel.
     */
    public function show(GuestIndexRequest $request, Guest $guest): View
    {
        return view('admin.guests.index', $this->listData($request) + [
            'selected' => $this->loadDetail($guest),
        ]);
    }

    /**
     * "Ubah catatan": job, drink preferences and background notes.
     */
    public function update(GuestNotesRequest $request, Guest $guest): RedirectResponse
    {
        $guest->update($request->guestData());

        return $this->backToDetail($guest, 'Catatan '.$guest->name.' disimpan.');
    }

    /**
     * "Buat akun member": create the member account, link it to the guest and mail the set-password link.
     */
    public function makeMember(MakeMemberRequest $request, Guest $guest): RedirectResponse
    {
        $member = DB::transaction(function () use ($request, $guest): User {
            $member = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => null,
                'role' => User::ROLE_MEMBER,
                'phone' => Guest::normalizePhone($request->validated('phone')),
                'member_number' => User::nextMemberNumber(),
                'is_active' => true,
            ]);

            $guest->update([
                'user_id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'email' => $member->email,
                'background' => $request->validated('background'),
                'preferences' => $request->preferences(),
            ]);

            return $member;
        });

        $member->sendSetPasswordLink();

        return $this->backToDetail($guest, 'Akun member '.$member->name.' dibuat');
    }

    /**
     * Rows, chips and counts for the list.
     *
     * @return array<string, mixed>
     */
    private function listData(GuestIndexRequest $request): array
    {
        $filter = $request->filter();
        $search = $request->search();

        $guests = Guest::query()
            ->withVisitStats()
            ->when($search, fn (Builder $query) => $this->search($query, $search))
            ->when($filter === 'sering', fn (Builder $query) => $query->whereHas('reservations', fn (Builder $reservations) => $reservations->where('attendance', 'present'), '>=', Guest::FREQUENT_VISITS))
            ->when($filter === 'baru', fn (Builder $query) => $query->where('created_at', '>=', now()->startOfMonth()))
            ->orderByDesc('last_visit_date')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'guests' => $guests,
            'filters' => GuestIndexRequest::FILTERS,
            'filter' => $filter,
            'search' => $search,
            'keep' => $request->keep(),
        ];
    }

    /**
     * Search by guest name, WhatsApp number or reservation code ("kode pass").
     *
     * @param  Builder<Guest>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $digits = Guest::normalizePhone($search);

        $query->where(function (Builder $query) use ($search, $digits): void {
            $query->where('name', 'like', '%'.$search.'%')
                ->orWhereHas('reservations', fn (Builder $reservations) => $reservations->where('code', 'like', '%'.strtoupper($search).'%'));

            if (strlen($digits) >= 4) {
                $query->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }

    /**
     * Stats, the member account and the 3 latest reservations for the detail panel.
     */
    private function loadDetail(Guest $guest): Guest
    {
        $guest->loadMissing('user');

        if (! isset($guest->present_visits_count)) {
            $guest = Guest::query()->withVisitStats()->with('user')->findOrFail($guest->getKey());
        }

        return $guest->setRelation('latestReservations', $guest->reservations()
            // Lapsed holds never became a reservation, so they are left out.
            ->where(fn (Builder $query) => $query->where('status', '!=', Reservation::STATUS_HOLD)->orWhere('hold_expires_at', '>', now()))
            ->where('status', '!=', Reservation::STATUS_EXPIRED)
            ->latest('date')
            ->latest('start_time')
            ->limit(3)
            ->get());
    }

    /**
     * Back to this guest's detail, keeping the list filter the admin came from.
     */
    private function backToDetail(Guest $guest, string $message): RedirectResponse
    {
        $keep = array_filter(request()->only(['filter', 'q', 'page']), 'filled');

        return redirect()
            ->route('admin.guests.show', ['guest' => $guest] + $keep)
            ->with('success', $message);
    }
}
