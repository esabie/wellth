<?php

use App\Actions\CreateCheckoutOrder;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use App\Support\FruitBaskets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the shop lists Wellth Fruit Basket with a view product action', function () {
    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->where('products.data', fn ($products) => collect($products)->contains(
                fn (array $item): bool => $item['slug'] === Product::FRUIT_BASKET_SLUG
                    && $item['name'] === 'Wellth Fruit Basket'
                    && $item['view_product'] === true
                    && $item['price_from'] === true
                    && $item['price'] === '400.00'
                    && $item['image'] === '/images/formulas/fruit-basket.jpg',
            ))
        );
});

test('the fruit basket page lists each basket type', function () {
    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();

    $this->get(route('shop.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Show')
            ->where('product.name', 'Wellth Fruit Basket')
            ->where('product.image', '/images/formulas/fruit-basket.jpg')
            ->where('product.chooses_basket_type', true)
            ->has('product.basket_types', 5)
            ->where('product.basket_types.0.name', 'Flourish')
            ->where('product.basket_types.0.price', '400.00')
            ->where('product.basket_types.0.ingredients', FruitBaskets::defaults()[0]['ingredients'])
            ->where('product.basket_types.4.name', 'Eden')
            ->where('product.basket_types.4.price', '1500.00')
        );
});

test('a fruit basket cannot be added without a basket type', function () {
    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();

    $this->from(route('shop.show', $product))
        ->post(route('cart.store'), [
            'product_id' => $product->id,
        ])
        ->assertRedirect(route('shop.show', $product))
        ->assertSessionHasErrors([
            'basket_type' => 'Please choose a basket type before adding Wellth Fruit Basket.',
        ]);

    expect(app(Cart::class)->count())->toBe(0);
});

test('a chosen fruit basket is added at that basket price', function () {
    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();

    $this->from(route('shop.show', $product))
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'basket_type' => 'vine',
        ])
        ->assertRedirect(route('shop.show', $product))
        ->assertSessionHas('open_cart', true);

    $item = app(Cart::class)->detailedItems()->first();

    expect($item)->not->toBeNull()
        ->and($item['basket_type'])->toBe('vine')
        ->and($item['option_label'])->toBe('Vine')
        ->and($item['unit_price'])->toBe('600.00')
        ->and($item['line_total'])->toBe('600.00')
        ->and(app(Cart::class)->meetsMinimumOrder())->toBeTrue();

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.0.option_label', 'Vine')
            ->where('items.0.unit_price', '600.00')
            ->where('subtotal', '600.00')
        );
});

test('checkout stores the chosen fruit basket name and price', function () {
    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();
    app(Cart::class)->add($product, 1, basketType: 'eden');

    $order = app(CreateCheckoutOrder::class)->handle(app(Cart::class), [
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_email' => 'ama@example.com',
        'shipping_line1' => '12 Independence Avenue',
        'shipping_city' => 'Accra',
        'shipping_region' => 'Greater Accra',
    ]);

    $item = $order->items->first();

    expect($item)->toBeInstanceOf(OrderItem::class)
        ->and($item->product_name)->toBe('Wellth Fruit Basket')
        ->and($item->basket_type)->toBe('eden')
        ->and($item->optionLabel())->toBe('Eden')
        ->and($item->unit_price)->toBe('1500.00')
        ->and($item->line_total)->toBe('1500.00')
        ->and($item->namedQuantity())->toBe('Wellth Fruit Basket × 1 (Eden)')
        ->and($order->subtotal)->toBe('1500.00');
});

test('two fruit basket types stay as separate cart lines', function () {
    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();

    $this->from(route('shop.show', $product))
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'basket_type' => 'flourish',
        ])
        ->assertRedirect(route('shop.show', $product));

    $this->from(route('shop.show', $product))
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'basket_type' => 'vine',
        ])
        ->assertRedirect(route('shop.show', $product));

    $items = app(Cart::class)->detailedItems();

    expect($items)->toHaveCount(2)
        ->and($items[0]['option_label'])->toBe('Flourish')
        ->and($items[0]['unit_price'])->toBe('400.00')
        ->and($items[1]['option_label'])->toBe('Vine')
        ->and($items[1]['unit_price'])->toBe('600.00')
        ->and(app(Cart::class)->subtotal())->toBe('1000.00');
});

test('updating one fruit basket quantity keeps the other basket type', function () {
    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();
    $cart = app(Cart::class);
    $cart->add($product, 1, basketType: 'flourish');
    $cart->add($product, 1, basketType: 'vine');

    $flourish = $cart->detailedItems()->firstWhere('basket_type', 'flourish');

    $this->from(route('cart.index'))
        ->patch(route('cart.update', $product), [
            'quantity' => 3,
            'line' => $flourish['key'],
        ])
        ->assertRedirect(route('cart.index'));

    $items = app(Cart::class)->detailedItems()->keyBy('basket_type');

    expect($items['flourish']['quantity'])->toBe(3)
        ->and($items['flourish']['line_total'])->toBe('1200.00')
        ->and($items['vine']['quantity'])->toBe(1)
        ->and($items['vine']['line_total'])->toBe('600.00')
        ->and(app(Cart::class)->subtotal())->toBe('1800.00');
});

test('hq order pages show the chosen fruit basket name', function () {
    $this->actingAs(User::factory()->create());

    $product = Product::query()->where('slug', Product::FRUIT_BASKET_SLUG)->firstOrFail();
    $order = Order::factory()->paid()->create();

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'product_sku' => $product->sku,
        'product_slug' => $product->slug,
        'unit_price' => '600.00',
        'quantity' => 1,
        'line_total' => '600.00',
        'basket_type' => 'vine',
    ]);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $order,
        'pageClass' => ViewOrder::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords($order->items)
        ->assertSee('Wellth Fruit Basket')
        ->assertSee('Vine');
});
