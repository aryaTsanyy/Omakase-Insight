<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

class AdminLayout extends Component
{
    /**
     * Create the admin layout (Figma page "Admin": Admin Rail, Search/Breadcrumb/Profile pills, Nav Flyout).
     *
     * @param  string  $group  Active rail group: dashboard, operasional, data or membership.
     * @param  string|null  $page  Active page label, shown in the breadcrumb and highlighted in the flyout.
     * @param  string|null  $title  Browser tab title; defaults to the page label.
     */
    public function __construct(
        public string $group = 'dashboard',
        public ?string $page = null,
        public ?string $title = null,
    ) {}

    /**
     * Navigation groups of the admin rail and the tiles inside each flyout.
     *
     * @return array<string, array{label: string, icon: string, route: string|null, items: list<array{label: string, icon: string, route: string|null, disabled?: bool}>}>
     */
    public function navigation(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'route' => 'admin.dashboard',
                'items' => [],
            ],
            'operasional' => [
                'label' => 'Operasional',
                'icon' => 'operasional',
                'route' => null,
                'items' => [
                    ['label' => 'Jadwal dan Kuota', 'icon' => 'jadwal', 'route' => 'admin.schedule.index'],
                    ['label' => 'Reservasi', 'icon' => 'reservasi', 'route' => 'admin.reservations.index'],
                    ['label' => 'Check-in', 'icon' => 'check-in', 'route' => 'admin.check-in.index'],
                    ['label' => 'Invoice', 'icon' => 'invoice', 'route' => 'admin.payments.index'],
                ],
            ],
            'data' => [
                'label' => 'Data',
                'icon' => 'data',
                'route' => null,
                'items' => [
                    ['label' => 'Rekap', 'icon' => 'rekap', 'route' => 'admin.recap'],
                    ['label' => 'Data Tamu', 'icon' => 'data-tamu', 'route' => 'admin.guests.index'],
                    ['label' => 'Setlist Menu', 'icon' => 'setlist-menu', 'route' => 'admin.menu.index'],
                    ['label' => 'Ulasan', 'icon' => 'ulasan', 'route' => 'admin.reviews.index'],
                ],
            ],
            'membership' => [
                'label' => 'Membership',
                'icon' => 'membership',
                'route' => null,
                'items' => [
                    ['label' => 'Kelola Membership', 'icon' => 'kelola-membership', 'route' => 'admin.members.index'],
                    ['label' => 'Undangan Event', 'icon' => 'jadwal', 'route' => null, 'disabled' => true],
                ],
            ],
        ];
    }

    /**
     * Resolve a named route, or "#" while that feature's route does not exist yet.
     */
    public function linkTo(?string $routeName): string
    {
        return $routeName && Route::has($routeName) ? route($routeName) : '#';
    }

    /**
     * Build the inline style that feeds an icon file to the .icon-mask class.
     */
    public function iconStyle(string $icon): string
    {
        return "--icon: url('".asset("images/icons/{$icon}.svg")."')";
    }

    /**
     * Initials for the profile avatar, e.g. "Owner Omakase" becomes "OO".
     */
    public function initials(?string $name): string
    {
        return collect(preg_split('/\s+/', trim((string) $name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.admin-layout');
    }
}
