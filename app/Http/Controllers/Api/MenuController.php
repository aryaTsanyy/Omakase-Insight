<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    /**
     * Display a listing of visible and unarchived menu items.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $category = $request->query('category');

        if ($category !== null && !array_key_exists((string) $category, MenuItem::CATEGORIES)) {
            throw ValidationException::withMessages([
                'category' => ['Kategori menu tidak valid.'],
            ]);
        }

        $query = MenuItem::query()
            ->whereNull('archived_at')
            ->where('is_visible', true)
            ->when($category, fn ($q) => $q->category($category))
            ->orderBy('sort_order')
            ->orderBy('name');

        return MenuItemResource::collection($query->get());
    }

    /**
     * Display the specified menu item.
     */
    public function show(MenuItem $menu): MenuItemResource
    {
        abort_if(! $menu->is_visible || $menu->archived_at !== null, 404);

        return new MenuItemResource($menu);
    }
}
