<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MemberIndexRequest;
use App\Http\Resources\MemberResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public member API (PRD /api/members): active members only, without personal data.
 * Unknown or inactive member number: 404 {"message": "Data tidak ditemukan."}.
 */
class MemberController extends Controller
{
    /**
     * GET /api/members?tier=
     */
    public function index(MemberIndexRequest $request): AnonymousResourceCollection
    {
        $members = User::members()
            ->where('is_active', true)
            ->withVisitStats()
            ->when($request->validated('tier'), fn ($query, string $tier) => $query->where('tier', $tier))
            ->orderBy('member_number')
            ->get();

        return MemberResource::collection($members);
    }

    /**
     * GET /api/members/{member_number}
     */
    public function show(string $memberNumber): MemberResource
    {
        $member = User::members()
            ->where('is_active', true)
            ->where('member_number', $memberNumber)
            ->withVisitStats()
            ->firstOrFail();

        return new MemberResource($member);
    }
}
