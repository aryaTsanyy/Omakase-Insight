<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MemberIndexRequest;
use App\Http\Requests\Admin\MemberRequest;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Kelola Membership (Figma page "Admin": 13 Kelola Membership 154:4643, 13b Konfirmasi nonaktifkan 155:4505,
 * 13c Akun dinonaktifkan 157:6041). Member accounts are created from Data Tamu ("Jadikan member");
 * here the admin reads them, edits the data and tier, switches access off/on, resends the set-password
 * link and deletes an account that has no reviews.
 */
class MemberController extends Controller
{
    /** Rows per page (the Figma panel fits 6 like Data Tamu). */
    public const PER_PAGE = 6;

    /**
     * List of one tab; the detail panel shows the first member of the page.
     */
    public function index(MemberIndexRequest $request): View
    {
        $data = $this->listData($request);
        $first = $data['members']->first();

        return view('admin.members.index', $data + [
            'selected' => $first ? $this->loadDetail($first) : null,
        ]);
    }

    /**
     * Same list with one member open in the detail panel (also when the member is in the other tab).
     */
    public function show(MemberIndexRequest $request, User $member): View
    {
        return view('admin.members.index', $this->listData($request) + [
            'selected' => $this->loadDetail($member),
        ]);
    }

    /**
     * "Ubah data": name, email, WhatsApp and tier; the linked guest record follows.
     */
    public function update(MemberRequest $request, User $member): RedirectResponse
    {
        DB::transaction(function () use ($request, $member): void {
            $member->update($request->memberData());
            $member->guest?->update($member->only(['name', 'phone', 'email']));
        });

        return $this->backToDetail($member, 'Data '.$member->name.' disimpan.');
    }

    /**
     * "Nonaktifkan akun" / "Aktifkan kembali" (also the "Urungkan" of the toast).
     * Reservations already made stay as they are.
     */
    public function toggleActive(User $member): RedirectResponse
    {
        $member->update(['is_active' => ! $member->is_active]);

        return $this->backToDetail(
            $member,
            'Akun '.$member->name.($member->is_active ? ' diaktifkan kembali' : ' dinonaktifkan'),
            undo: true,
        );
    }

    /**
     * "Kirim ulang tautan": a fresh set-password link while the member has not chosen a password.
     */
    public function resendLink(User $member): RedirectResponse
    {
        if ($member->hasSetPassword()) {
            return $this->backToDetail($member, error: $member->name.' sudah mengatur kata sandi. Untuk lupa kata sandi, member memakai Lupa kata sandi di halaman masuk.');
        }

        $member->sendSetPasswordLink();

        return $this->backToDetail($member, 'Tautan atur kata sandi dikirim ulang ke '.$member->email);
    }

    /**
     * "Hapus akun": only without reviews (reviews are deleted with the account); the guest data and
     * reservations stay in Data Tamu. With reviews the admin deactivates instead.
     */
    public function destroy(User $member): RedirectResponse
    {
        if ($member->reviews()->exists()) {
            return $this->backToDetail($member, error: $member->name.' sudah menulis ulasan, jadi akunnya tidak bisa dihapus. Nonaktifkan akun saja, riwayatnya tetap tersimpan.');
        }

        $member->delete();

        return redirect()
            ->route('admin.members.index', array_filter(request()->only(['tab', 'q']), 'filled'))
            ->with('success', 'Akun member '.$member->name.' dihapus. Data tamunya tetap ada di Data tamu.');
    }

    /**
     * Rows and counts for the list.
     *
     * @return array<string, mixed>
     */
    private function listData(MemberIndexRequest $request): array
    {
        $tab = $request->tab();
        $search = $request->search();

        $members = User::members()
            ->withVisitStats()
            ->where('is_active', $tab === 'aktif')
            ->when($search, fn (Builder $query) => $this->search($query, $search))
            ->latest()
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'members' => $members,
            'tabs' => MemberIndexRequest::TABS,
            'tab' => $tab,
            'search' => $search,
            'keep' => $request->keep(),
            'activeCount' => User::members()->where('is_active', true)->count(),
            'inactiveCount' => User::members()->where('is_active', false)->count(),
        ];
    }

    /**
     * Search by name, email, member number or WhatsApp number.
     *
     * @param  Builder<User>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $digits = Guest::normalizePhone($search);

        $query->where(function (Builder $query) use ($search, $digits): void {
            $query->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('member_number', 'like', '%'.strtoupper($search).'%');

            if (strlen($digits) >= 4) {
                $query->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }

    /**
     * Stats, guest record and the next upcoming reservation (named in the deactivate dialog).
     */
    private function loadDetail(User $member): User
    {
        $member = User::members()->withVisitStats()->with('guest')->withCount('reviews')->findOrFail($member->getKey());

        return $member->setRelation('nextReservation', $member->reservations()
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('start_time')
            ->first());
    }

    /**
     * Back to this member's detail, keeping the tab the admin came from.
     */
    private function backToDetail(User $member, ?string $success = null, ?string $error = null, bool $undo = false): RedirectResponse
    {
        $keep = array_filter(request()->only(['tab', 'q', 'page']), 'filled');

        $redirect = redirect()->route('admin.members.show', ['member' => $member] + $keep);

        if ($error !== null) {
            return $redirect->withErrors(['member' => $error]);
        }

        return $redirect->with('success', $success)->with('undo_toggle', $undo ? $member->getKey() : null);
    }
}
