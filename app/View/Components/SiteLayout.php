<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

class SiteLayout extends Component
{
    public function __construct(public ?string $title = null, public bool $wizard = false, public string $navbar = 'light') {}

    public function linkTo(string $routeName, string $fallback = '#'): string
    {
        return Route::has($routeName) ? route($routeName) : $fallback;
    }

    public function render(): View
    {
        return view('components.site-layout');
    }
}
