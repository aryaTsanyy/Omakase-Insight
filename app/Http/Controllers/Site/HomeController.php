<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Services\LiveRoom;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Homepage (Arya). Each feature fills its own section through a partial, e.g. site/menu/_home.
 */
class HomeController extends Controller
{
    /** The running Omakase season, shown on the season card (Figma: Season 01, First Rain). */
    public const SEASON = [
        'label' => 'Season 01',
        'name' => 'First Rain',
        'tagline' => 'The scent, the rain, and the calm after.',
        'from' => '2026-11-14',
        'to' => '2027-02-14',
    ];

    /**
     * Show the homepage with the data its partials need.
     */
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

    /**
     * Only the content of the "Live from the room" card, fetched again every 30 seconds by the homepage.
     */
    public function live(LiveRoom $liveRoom): View
    {
        return view('site.home._live', ['live' => $liveRoom->snapshot()]);
    }

    /**
     * Season dates plus "Day X of Y" (day is null outside the season).
     *
     * @return array{label: string, name: string, tagline: string, from: Carbon, to: Carbon, days: int, day: int|null}
     */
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
