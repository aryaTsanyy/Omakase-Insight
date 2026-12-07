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
     * @param  bool  $wizard  Reservation wizard pages use the full-width "Navbar / Non-member" header and no footer.
     */
    public function __construct(public ?string $title = null, public bool $wizard = false) {}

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
     * Navigation links in the wizard header (Figma: Navbar / Type=Non-member).
     *
     * @return list<array{label: string, href: string}>
     */
    public function wizardLinks(): array
    {
        $home = url('/');

        return [
            ['label' => 'The Story', 'href' => $home],
            ['label' => 'Omakase', 'href' => $home.'#omakase'],
            ['label' => 'Café', 'href' => $home.'#cafe'],
            ['label' => 'Visit', 'href' => $home.'#visit'],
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
