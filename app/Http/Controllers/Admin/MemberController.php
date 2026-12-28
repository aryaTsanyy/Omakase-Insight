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

class MemberController extends Controller
{
    public const PER_PAGE = 6;

    public function index(MemberIndexRequest $request): View
    {
        $data = $this->listData($request);
        $first = $data['members']->first();

        return view('admin.members.index', $data + [
            'selected' => $first ? $this->loadDetail($first) : null,
        ]);
    }

    public function show(MemberIndexRequest $request, User $member): View
    {
        return view('admin.members.index', $this->listData($request) + [
            'selected' => $this->loadDetail($member),
        ]);
    }

    public function update(MemberRequest $request, User $member): RedirectResponse
    {
        DB::transaction(function () use ($request, $member): void {
            $member->update($request->memberData());
            $member->guest?->update($member->only(['name', 'phone', 'email']));
        });

        return $this->backToDetail($member, 'Data '.$member->name.' disimpan.');
    }

    public function toggleActive(User $member): RedirectResponse
    {
        $member->update(['is_active' => ! $member->is_active]);

        return $this->backToDetail(
            $member,
            'Akun '.$member->name.($member->is_active ? ' diaktifkan kembali' : ' dinonaktifkan'),
            undo: true,
        );
    }

    // Untuk akun lama yang dibuat sebelum ada sandi sementara.
    public function setTemporaryPassword(User $member): RedirectResponse
    {
        if ($member->password !== null) {
            return $this->backToDetail($member, error: $member->name.' sudah punya kata sandi.');
        }

        $member->update(['password' => User::TEMPORARY_PASSWORD]);

        return $this->backToDetail($member, 'Sandi sementara '.$member->name.': '.User::TEMPORARY_PASSWORD);
    }

    // Ulasan ikut terhapus bersama akun, jadi member yang punya ulasan hanya bisa dinonaktifkan.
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

    private function search(Builder $query, string $search): void
    {
        $digits = Guest::normalizePhone($search);

        $query->where(fn (Builder $query) => $query
            ->whereLike('name', "%{$search}%")
            ->orWhereLike('email', "%{$search}%")
            ->orWhereLike('member_number', '%'.strtoupper($search).'%')
            ->when(strlen($digits) >= 4, fn (Builder $query) => $query->orWhereLike('phone', "%{$digits}%")));
    }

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
