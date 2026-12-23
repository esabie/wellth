<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('shop catalog lists active products that have images', function () {
    Product::factory()->create([
        'name' => 'Turmeric Glow Shot',
        'image_path' => 'products/turmeric.jpg',
        'bottle_size' => '60ml',
    ]);
    Product::factory()->inactive()->create([
        'name' => 'Draft Juice',
        'image_path' => 'products/draft.jpg',
    ]);
    Product::factory()->create([
        'name' => 'Ginger Fire Shot',
        'image_path' => null,
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('products.data', fn ($products) => collect($products)->contains(
                fn (array $item): bool => $item['name'] === 'Turmeric Glow Shot'
                    && $item['bottle_size'] === '60ml',
            ))
            ->where('products.data', fn ($products) => collect($products)->doesntContain(
                fn (array $item): bool => $item['name'] === 'Draft Juice',
            ))
            ->has('categories')
        );
});

test('shop catalog can filter by category slug', function () {
    $shots = Category::factory()->create(['name' => 'Wellness Shots', 'slug' => 'wellness-shots']);
    $juices = Category::factory()->create(['name' => 'Juices', 'slug' => 'juices']);

    Product::factory()->create([
        'category_id' => $shots->id,
        'name' => 'Ginger Fire Shot',
        'image_path' => 'products/ginger.jpg',
    ]);
    Product::factory()->create([
        'category_id' => $juices->id,
        'name' => 'Green Recovery Juice',
        'image_path' => 'products/green.jpg',
    ]);

    $this->get(route('shop.index', ['category' => 'wellness-shots']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Ginger Fire Shot')
            ->where('filters.category', 'wellness-shots')
        );
});

test('shop catalog resolves formula catalog images when products have no upload', function () {
    Product::factory()->create([
        'name' => 'Ginja',
        'slug' => 'ginja',
        'image_path' => null,
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('products.data', fn ($products) => collect($products)->contains(
                fn (array $item): bool => $item['image'] === '/images/formulas/ginger.jpg',
            ))
        );
});

test('shop catalog prefers uploaded product images over formula catalog images', function () {
    Product::factory()->create([
        'name' => 'Ginja',
        'slug' => 'ginja',
        'image_path' => 'products/custom-ginja.jpg',
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('products.data.0.image', '/storage/products/custom-ginja.jpg')
        );
});

test('shop catalog hides products without a storefront image', function () {
    Product::factory()->create([
        'name' => 'Weekly Shot Pack',
        'slug' => 'weekly-shot-pack',
        'image_path' => null,
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('products.data', fn ($products) => collect($products)->doesntContain(
                fn (array $item): bool => $item['slug'] === 'weekly-shot-pack',
            ))
        );
});

test('the monthly subscription is listed with a view product action', function () {
    Product::factory()->create([
        'name' => 'Wellth Monthly',
        'slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'image_path' => 'products/monthly.jpg',
    ]);
    Product::factory()->create([
        'name' => 'Ginja',
        'slug' => 'ginja',
        'image_path' => 'products/ginja.jpg',
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('products.data', fn ($products) => collect($products)->contains(
                fn (array $item): bool => $item['slug'] === Product::MONTHLY_SUBSCRIPTION_SLUG
                    && $item['view_product'] === true,
            ))
            ->where('products.data', fn ($products) => collect($products)->contains(
                fn (array $item): bool => $item['slug'] === 'ginja' && $item['view_product'] === false,
            ))
        );
});

test('shop catalog only lists categories that have storefront products', function () {
    $shots = Category::factory()->create(['name' => 'Wellness Shots', 'slug' => 'wellness-shots']);
    Category::factory()->create(['name' => 'Bundles', 'slug' => 'bundles']);

    Product::factory()->create([
        'category_id' => $shots->id,
        'name' => 'Ginja',
        'slug' => 'ginja',
        'image_path' => null,
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('categories', fn ($categories) => collect($categories)->contains(
                fn (array $category): bool => $category['slug'] === 'wellness-shots',
            ))
            ->where('categories', fn ($categories) => collect($categories)->doesntContain(
                fn (array $category): bool => $category['slug'] === 'bundles',
            ))
        );
});
