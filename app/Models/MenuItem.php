<?php

namespace App\Models;

use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['category', 'name', 'sort_order', 'brew_method', 'bean_origin', 'tasting_notes', 'description', 'price', 'is_visible', 'archived_at'])]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    public const CATEGORY_OMAKASE = 'omakase';

    public const CATEGORY_EVERYDAY = 'everyday';

    /**
     * Category values stored in English, with the Indonesian label shown on screen.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        self::CATEGORY_OMAKASE => 'Musim ini',
        self::CATEGORY_EVERYDAY => 'Everyday Menu',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Items shown on the customer pages: visible and not archived.
     *
     * @param  Builder<MenuItem>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_visible', true)->whereNull('archived_at');
    }

    /**
     * Items in the "Arsip" tab.
     *
     * @param  Builder<MenuItem>  $query
     */
    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }

    /**
     * Items of one category: omakase or everyday.
     *
     * @param  Builder<MenuItem>  $query
     */
    #[Scope]
    protected function category(Builder $query, string $category): void
    {
        $query->where('category', $category);
    }

    public static function omakaseIsFull(): bool
    {
        return static::query()->visible()->category(self::CATEGORY_OMAKASE)->count() >= 4;
    }
}
