<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Support\FormulaCatalog;
use App\Support\FruitBaskets;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shots = Category::query()->where('slug', 'wellness-shots')->firstOrFail();
        $juices = Category::query()->where('slug', 'cold-pressed-juices')->firstOrFail();
        $bundles = Category::query()->where('slug', 'bundles')->firstOrFail();
        $fruitBaskets = Category::query()->where('slug', 'fruit-baskets')->firstOrFail();
        $formulas = app(FormulaCatalog::class)->all();
        $formulaSlugs = $formulas->pluck('product_slug');

        $sort = 1;
        foreach ($formulas as $formula) {
            Product::query()->updateOrCreate(
                ['slug' => $formula['product_slug']],
                [
                    'category_id' => $shots->id,
                    'name' => $formula['name'],
                    'sku' => $formula['sku'],
                    'short_description' => $formula['blurb'],
                    'description' => $formula['description'],
                    'bottle_size' => $formula['bottle_size'] ?? null,
                    'taste' => $formula['taste'],
                    'ritual' => $formula['ritual'],
                    'highlights' => $formula['highlights'],
                    'ingredients' => $formula['ingredients'],
                    'price' => $formula['price'],
                    'compare_at_price' => null,
                    'stock_quantity' => $formula['stock_quantity'],
                    'image_path' => $formula['image'],
                    'is_active' => true,
                    'sort_order' => $sort++,
                ],
            );
        }

        $bouquet = Product::query()->firstOrNew(['slug' => 'weekly-shot-pack']);

        $bouquet->fill([
            'category_id' => $bundles->id,
            'name' => 'Wellth Bouquet',
            'sku' => 'WL-BOUQUET',
            'short_description' => 'A ready-made mixed box of all five shots with no choosing required.',
            'description' => 'Ten bottles for the week ahead: two of each Wellth formula. Ginja, Glow Getter, Ruby Rush, Crave Control, and Belly Reset — mixed, packed, and ready for your daily ritual.',
            'bottle_size' => '12 × 60ml',
            'pack_units' => 10,
            'taste' => null,
            'ritual' => 'One shot a day. Let the mix rotate through your week.',
            'highlights' => [
                '2 × every Wellth formula',
                'Ready-made — no building required',
                'Best value way to try the full range',
            ],
            'ingredients' => null,
            'price' => 230.00,
            'compare_at_price' => null,
            'stock_quantity' => $bouquet->exists ? $bouquet->stock_quantity : 40,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        if (blank($bouquet->image_path)) {
            $bouquet->image_path = '/images/formulas/bouquet.jpg';
        }

        $bouquet->save();

        $monthly = Product::query()->firstOrNew(['slug' => Product::MONTHLY_SUBSCRIPTION_SLUG]);

        $monthly->fill([
            'category_id' => $bundles->id,
            'name' => 'Wellth Monthly',
            'sku' => 'WL-MONTHLY',
            'short_description' => 'A month of shots ~ 30 bottles, mixed and ready, with no choosing required.',
            'description' => 'Thirty bottles for the month ahead: five of each Wellth formula. Ginja, Glow Getter, Ruby Rush, Crave Control, Belly Reset, and ABC — mixed, packed, and ready for your daily ritual.',
            'bottle_size' => '30 × 60ml',
            'pack_units' => 30,
            'chooses_pack' => true,
            'taste' => null,
            'ritual' => 'One shot a day. Let the mix carry you through the month.',
            'highlights' => [
                '5 × every Wellth formula',
                '30 bottles for the month',
            ],
            'ingredients' => null,
            'price' => 575.00,
            'compare_at_price' => null,
            'stock_quantity' => $monthly->exists ? $monthly->stock_quantity : 40,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        if (blank($monthly->image_path)) {
            $monthly->image_path = '/images/formulas/wellth-monthly-sets.jpg';
        }

        $monthly->save();

        Product::query()->updateOrCreate(
            ['slug' => 'cloudy-carrot'],
            [
                'category_id' => $juices->id,
                'name' => 'Cloudy Carrot',
                'sku' => 'WL-CLOUDY-CARROT',
                'short_description' => 'Carrot, banana and milk, warmed with cinnamon.',
                'description' => 'Sweet carrot and banana blended with milk and condensed milk, finished with cinnamon. A creamy, naturally cloudy 300ml drink for the everyday ritual.',
                'bottle_size' => '300ml',
                'pack_units' => 1,
                'taste' => 'Sweet carrot and banana with a warm cinnamon finish.',
                'ritual' => 'Best chilled, with breakfast or as an afternoon lift.',
                'highlights' => [
                    'Carrot, banana, milk and cinnamon',
                    'Creamy and naturally cloudy',
                    'Blended and bottled fresh',
                ],
                'ingredients' => [
                    ['name' => 'Carrot', 'image' => '/images/ingredients/carrot.jpg'],
                    ['name' => 'Milk', 'image' => '/images/ingredients/milk.jpg'],
                    ['name' => 'Condensed milk', 'image' => '/images/ingredients/condensed-milk.jpg'],
                    ['name' => 'Cinnamon', 'image' => '/images/ingredients/cinnamon.jpg'],
                    ['name' => 'Banana', 'image' => '/images/ingredients/banana.jpg'],
                ],
                'price' => 20.00,
                'compare_at_price' => null,
                'stock_quantity' => 50,
                'image_path' => '/images/formulas/cloudy-carrot.jpg',
                'is_active' => true,
                'sort_order' => $sort++,
            ],
        );

        $tigernut = Product::query()->firstOrNew(['slug' => 'tigernut-drink']);

        $tigernut->fill([
            'category_id' => $juices->id,
            'name' => 'Tigernut Drink',
            'sku' => 'WL-TIGERNUT',
            'short_description' => 'Tigernut, ginger and dates, blended with water.',
            'description' => 'Earthy tigernut blended with ginger warmth and natural date sweetness, finished with water. A smooth 300ml drink for the everyday ritual.',
            'bottle_size' => '300ml',
            'pack_units' => 1,
            'taste' => 'Nutty tigernut with soft date sweetness and a ginger edge.',
            'ritual' => 'Best chilled, with breakfast or as an afternoon sip.',
            'highlights' => [
                'Tigernut, ginger, dates and water',
                'Naturally sweet and earthy',
                'Blended and bottled fresh',
            ],
            'ingredients' => [
                ['name' => 'Tigernut', 'image' => '/images/ingredients/tigernut.jpg'],
                ['name' => 'Ginger', 'image' => '/images/ingredients/ginger.jpg'],
                ['name' => 'Dates', 'image' => '/images/ingredients/dates.jpg'],
                ['name' => 'Water', 'image' => '/images/ingredients/water.jpg'],
            ],
            'price' => 20.00,
            'compare_at_price' => null,
            'stock_quantity' => $tigernut->exists ? $tigernut->stock_quantity : 0,
            'stock_with_ginger' => $tigernut->exists ? $tigernut->stock_with_ginger : 50,
            'stock_without_ginger' => $tigernut->exists ? $tigernut->stock_without_ginger : 50,
            'image_path' => '/images/formulas/tigernut.jpg',
            'is_active' => true,
            'sort_order' => $sort,
        ]);

        $tigernut->save();

        $fruitBasket = Product::query()->updateOrCreate(
            ['slug' => Product::FRUIT_BASKET_SLUG],
            [
                'category_id' => $fruitBaskets->id,
                'name' => 'Wellth Fruit Basket',
                'sku' => 'WL-FRUIT-BASKET',
                'short_description' => 'Choose Flourish, Bloom, Vine, Blossom, or Eden.',
                'description' => 'A Wellth fruit basket arranged with fresh fruit. Pick the basket that fits the occasion, then add it to your cart.',
                'bottle_size' => null,
                'pack_units' => 1,
                'taste' => null,
                'ritual' => null,
                'highlights' => null,
                'ingredients' => null,
                'basket_types' => FruitBaskets::defaults(),
                'price' => 400.00,
                'compare_at_price' => null,
                'stock_quantity' => 20,
                'is_active' => true,
                'sort_order' => 90,
            ],
        );

        if (blank($fruitBasket->image_path)) {
            $fruitBasket->image_path = '/images/formulas/fruit-basket.jpg';
            $fruitBasket->save();
        }

        Product::query()
            ->whereNotIn('slug', $formulaSlugs->push('weekly-shot-pack', Product::MONTHLY_SUBSCRIPTION_SLUG, 'cloudy-carrot', 'tigernut-drink', 'abc', Product::FRUIT_BASKET_SLUG)->all())
            ->update(['is_active' => false]);
    }
}
