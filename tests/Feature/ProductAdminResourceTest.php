<?php

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('editing a product price keeps a public catalog image', function () {
    $this->actingAs(User::factory()->create());

    $product = Product::factory()->create([
        'name' => 'Wellth Monthly',
        'slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'price' => 575,
        'image_path' => '/images/formulas/wellth-monthly.jpg',
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertOk()
        ->fillForm([
            'price' => 550,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $product->refresh();

    expect($product->price)->toBe('550.00')
        ->and($product->image_path)->toBe('/images/formulas/wellth-monthly.jpg');
});
