<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Services\LiveRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    public const SEASON = [
        'label' => 'Season 01',
        'name' => 'First Rain',
        'tagline' => 'The scent, the rain, and the calm after.',
        'from' => '2026-11-14',
        'to' => '2027-02-14',
    ];

    public function __invoke(LiveRoom $liveRoom): View
    {
        $menuItems = MenuItem::visible()->orderBy('sort_order')->get()->groupBy('category');

        return view('site.home', [
            'omakaseCourses' => $menuItems->get(MenuItem::CATEGORY_OMAKASE, collect()),
            'everydayItems' => $menuItems->get(MenuItem::CATEGORY_EVERYDAY, collect()),
            'season' => $this->season(),
            'live' => $liveRoom->snapshot(),
        ]);
    }

    public function live(LiveRoom $liveRoom): JsonResponse
    {
        return response()->json($liveRoom->snapshot());
    }

    private function season(): array
    {
        $from = Carbon::parse(self::SEASON['from']);
        $to = Carbon::parse(self::SEASON['to']);

        return [
            ...self::SEASON,
            'from' => $from,
            'to' => $to,
            'days' => (int) $from->diffInDays($to) + 1,
            'day' => today()->betweenIncluded($from, $to) ? (int) $from->diffInDays(today()) + 1 : null,
        ];
    }
}
