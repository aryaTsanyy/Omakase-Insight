<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    /**
     * Seed the Season 01 "First Rain" Omakase setlist (4 courses) and the everyday menu from the homepage design.
     */
    public function run(): void
    {
        $omakaseCourses = [
            ['name' => 'Petrichor', 'brew_method' => 'Filter, V60', 'bean_origin' => 'Kintamani, Bali', 'tasting_notes' => 'Wet earth, citrus, tea-like', 'description' => 'Dry grounds meet the first pour, like rain on hot ground.'],
            ['name' => 'Hujan', 'brew_method' => 'Coffee and soda', 'bean_origin' => 'Gayo, Aceh', 'tasting_notes' => 'Sparkling, bright, honey', 'description' => 'Coffee and soda, served as a small game: pick a card blind, then taste.'],
            ['name' => 'Reda', 'brew_method' => 'Ristretto and milk', 'bean_origin' => 'Toraja', 'tasting_notes' => 'Cocoa, caramel, round', 'description' => 'A small, strong milk coffee for when the rain stops.'],
            ['name' => 'Brûlée Brownie', 'brew_method' => null, 'bean_origin' => null, 'tasting_notes' => 'Burnt sugar, dark chocolate', 'description' => 'Burnt cheesecake brownie, torched at the bar to close the session.'],
        ];

        foreach ($omakaseCourses as $index => $course) {
            MenuItem::create([
                ...$course,
                'category' => MenuItem::CATEGORY_OMAKASE,
                'sort_order' => $index + 1,
                'price' => null,
                'is_visible' => true,
            ]);
        }

        $everydayMenu = [
            ['name' => 'Latte', 'price' => 35000, 'description' => 'Velvety milk over a ristretto.'],
            ['name' => 'Ice Americano', 'price' => 28000, 'description' => 'Espresso over ice, clean and bright.'],
            ['name' => 'Es Kopi Susu Insight', 'price' => 25000, 'description' => 'Our house milk coffee with palm sugar.'],
            ['name' => 'Dirty Latte', 'price' => 33000, 'description' => 'Cold milk, hot espresso poured on top.'],
            ['name' => 'Mont Blanc', 'price' => 33000, 'description' => 'Espresso under a cloud of sweet cream.'],
            ['name' => 'Filter Coffee', 'price' => 50000, 'brew_method' => 'V60', 'description' => 'Speciality beans, ask the barista what is on the slow bar.'],
            ['name' => 'Cold Brew Original', 'price' => 25000, 'brew_method' => 'Cold brew', 'description' => 'Slow-steeped, smooth and low in acidity.'],
            ['name' => 'Cold Brew Yuzu', 'price' => 34000, 'brew_method' => 'Cold brew', 'description' => 'Cold brew with a bright yuzu finish.'],
            ['name' => 'Cold Brew Berry', 'price' => 34000, 'brew_method' => 'Cold brew', 'description' => 'Cold brew with a juicy berry finish.'],
            ['name' => 'Matcha', 'price' => 28000, 'description' => 'Matcha whisked with milk.'],
            ['name' => 'Cheesecake', 'price' => 28000, 'description' => 'Creamy, baked in-house.'],
        ];

        foreach ($everydayMenu as $index => $item) {
            MenuItem::create([
                'brew_method' => null,
                ...$item,
                'category' => MenuItem::CATEGORY_EVERYDAY,
                'sort_order' => $index + 1,
                'is_visible' => true,
            ]);
        }

        MenuItem::create([
            'category' => MenuItem::CATEGORY_OMAKASE,
            'name' => 'Kemarau',
            'sort_order' => 1,
            'brew_method' => 'Espresso tonic',
            'description' => 'Course from a previous test season, kept in the archive.',
            'is_visible' => false,
            'archived_at' => now()->subMonth(),
        ]);
    }
}
