<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('product belongs to a category', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);

    expect($product->category->is($category))->toBeTrue();
});

test('active scope filters correctly', function () {
    $activeProducts = Product::factory()->count(2)->create();
    $inactiveProduct = Product::factory()->inactive()->create();

    expect(Product::query()->active()->whereKey($activeProducts->modelKeys())->count())->toBe(2)
        ->and(Product::query()->active()->whereKey($inactiveProduct)->exists())->toBeFalse();
});
