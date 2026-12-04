<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\View\View;

/**
 * Homepage (Arya). Each feature fills its own section through a partial, e.g. site/menu/_home.
 */
class HomeController extends Controller
{
    /**
     * Show the homepage with the data its partials need.
     */
    public function __invoke(): View
    {
        $menuItems = MenuItem::visible()->orderBy('sort_order')->get()->groupBy('category');

        return view('site.home', [
            'omakaseCourses' => $menuItems->get(MenuItem::CATEGORY_OMAKASE, collect()),
            'everydayItems' => $menuItems->get(MenuItem::CATEGORY_EVERYDAY, collect()),
        ]);
    }
}
