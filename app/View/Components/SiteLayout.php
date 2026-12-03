<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

class SiteLayout extends Component
{
    /**
     * Create the customer-facing layout (Figma: Navbar "Website" + Section/Footer).
     *
     * @param  string|null  $title  Page title shown before the app name in the browser tab.
     */
    public function __construct(public ?string $title = null) {}

    /**
     * Resolve a named route, falling back to a URL while that feature's route does not exist yet.
     */
    public function linkTo(string $routeName, string $fallback = '#'): string
    {
        return Route::has($routeName) ? route($routeName) : $fallback;
    }

    /**
     * Main navigation links in the header (homepage sections).
     *
     * @return list<array{label: string, href: string}>
     */
    public function menuLinks(): array
    {
        $home = url('/');

        return [
            ['label' => 'Café & menu', 'href' => $home.'#cafe'],
            ['label' => 'Omakase', 'href' => $home.'#omakase'],
            ['label' => 'Work here', 'href' => $home.'#work-here'],
            ['label' => 'Find us', 'href' => $home.'#visit'],
        ];
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.site-layout');
    }
}
