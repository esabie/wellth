<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Wellness Shots',
                'slug' => 'wellness-shots',
                'description' => 'Concentrated daily shots for immunity, energy, and recovery.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Juices',
                'slug' => 'cold-pressed-juices',
                'description' => '300ml drinks bottled for everyday sipping.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Bundles',
                'slug' => 'bundles',
                'description' => 'Curated shot bouquets — a ready-made mix for the week.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Fruit Baskets',
                'slug' => 'fruit-baskets',
                'description' => 'Fresh fruit baskets arranged for gifting and sharing.',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                $category,
            );
        }
    }
}
