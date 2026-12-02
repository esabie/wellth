<?php

use App\Actions\CreateCheckoutOrder;
use App\Enums\ProductTag;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Cart;
use App\Support\PackingReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

test('the monthly pack page lists shots for a custom mix', function () {
    $monthly = Product::factory()->create([
        'name' => 'Wellth Monthly',
        'slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'pack_units' => 30,
        'price' => 550,
        'ritual' => 'One shot a day.',
        'bottle_size' => '30 × 60ml',
    ]);
    Product::factory()->create(['name' => 'Ginja', 'slug' => 'ginja']);
    Product::factory()->create([
        'name' => 'Soon Shot',
        'slug' => 'soon-shot',
        'tags' => [ProductTag::ComingSoon->value],
    ]);
    Product::factory()->drink()->create(['name' => 'Tigernut Drink', 'slug' => 'tigernut-drink']);
    Product::factory()->create(['name' => 'Wellth Bouquet', 'slug' => 'weekly-shot-pack', 'pack_units' => 10]);

    $this->get(route('shop.show', $monthly))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Formulas/Show')
            ->where('formula.chooses_pack', true)
            ->has('formula.shots', 1)
            ->where('formula.shots.0.name', 'Ginja')
            ->where('formula.standard_pack', [
                ['name' => 'Ginja', 'quantity' => 5],
            ])
        );
});

test('a renamed pack still offers the standard and custom choice', function () {
    $pack = Product::factory()->create([
        'name' => 'The Goodness Pack',
        'slug' => 'wellth-ritual',
        'chooses_pack' => true,
        'pack_units' => 30,
        'price' => 550,
        'ritual' => 'One shot a day.',
        'bottle_size' => '30 × 60ml',
        'image_path' => 'products/monthly.jpg',
    ]);
    $ginja = Product::factory()->create([
        'name' => 'Ginja',
        'slug' => 'ginja',
        'image_path' => 'products/ginja.jpg',
    ]);

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data', fn ($products) => collect($products)->contains(
                fn (array $item): bool => $item['slug'] === 'wellth-ritual'
                    && $item['view_product'] === true,
            ))
        );

    $this->get(route('shop.show', $pack))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Formulas/Show')
            ->where('formula.chooses_pack', true)
            ->where('formula.shots.0.name', 'Ginja')
            ->where('formula.standard_pack.0', ['name' => 'Ginja', 'quantity' => 5])
        );

    $this->post(route('cart.store'), [
        'product_id' => $pack->id,
        'pack' => [
            ['product_id' => $ginja->id, 'quantity' => 30],
        ],
    ])->assertRedirect()->assertSessionHas('open_cart', true);

    expect(app(Cart::class)->detailedItems()[0]['pack_label'] ?? null)->toBe('30 × Ginja')
        ->and(PackingReport::formulasForSlug('wellth-ritual'))->toBe(PackingReport::MONTHLY_FORMULAS);
});

test('the monthly page spells out the standard pack', function () {
    $monthly = Product::factory()->create([
        'name' => 'Wellth Monthly',
        'slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'pack_units' => 30,
        'ritual' => 'One shot a day.',
        'bottle_size' => '30 × 60ml',
    ]);

    foreach ([
        'ginja' => 'Ginja',
        'glow-getter' => 'Glow Getter',
        'ruby-rush' => 'Ruby Rush',
        'crave-control' => 'Crave Control',
        'tropic-cool' => 'Belly Reset',
        'abc' => 'ABC',
    ] as $slug => $name) {
        Product::factory()->create([
            'slug' => $slug,
            'name' => $name,
        ]);
    }

    $this->get(route('shop.show', $monthly))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('formula.standard_pack', [
                ['name' => 'Ginja', 'quantity' => 5],
                ['name' => 'Glow Getter', 'quantity' => 5],
                ['name' => 'Ruby Rush', 'quantity' => 5],
                ['name' => 'Crave Control', 'quantity' => 5],
                ['name' => 'Belly Reset', 'quantity' => 5],
                ['name' => 'ABC', 'quantity' => 5],
            ])
        );
});

test('a custom monthly pack must add up to thirty shots', function () {
    [$monthly, $ginja] = monthlyPackProducts();

    $this->post(route('cart.store'), [
        'product_id' => $monthly->id,
        'pack' => [
            ['product_id' => $ginja->id, 'quantity' => 29],
        ],
    ])->assertSessionHasErrors('pack');

    expect(app(Cart::class)->count())->toBe(0);
});

test('a custom monthly pack cannot include a drink', function () {
    [$monthly] = monthlyPackProducts();
    $drink = Product::factory()->drink()->create(['name' => 'Cloudy Carrot']);

    $this->post(route('cart.store'), [
        'product_id' => $monthly->id,
        'pack' => [
            ['product_id' => $drink->id, 'quantity' => 30],
        ],
    ])->assertSessionHasErrors('pack');

    expect(app(Cart::class)->count())->toBe(0);
});

test('a custom monthly pack is added at the pack price', function () {
    [$monthly, $ginja, $abc] = monthlyPackProducts();

    $this->post(route('cart.store'), [
        'product_id' => $monthly->id,
        'pack' => [
            ['product_id' => $ginja->id, 'quantity' => 20],
            ['product_id' => $abc->id, 'quantity' => 10],
        ],
    ])->assertRedirect()->assertSessionHas('open_cart', true);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->has('items', 1)
            ->where('items.0.product.name', 'Wellth Monthly')
            ->where('items.0.quantity', 1)
            ->where('items.0.pack_label', '10 × ABC, 20 × Ginja')
            ->where('subtotal', '550.00')
        );
});

test('the standard monthly pack does not store a custom mix', function () {
    [$monthly] = monthlyPackProducts();

    $this->post(route('cart.store'), [
        'product_id' => $monthly->id,
    ])->assertRedirect();

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.0.pack_label', null)
            ->where('items.0.quantity', 1)
        );
});

test('changing a custom pack quantity keeps the chosen shots', function () {
    [$monthly, $ginja, $abc] = monthlyPackProducts();

    $this->post(route('cart.store'), [
        'product_id' => $monthly->id,
        'pack' => [
            ['product_id' => $ginja->id, 'quantity' => 20],
            ['product_id' => $abc->id, 'quantity' => 10],
        ],
    ]);

    $key = array_key_first(app(Cart::class)->items());

    $this->patch(route('cart.update', $monthly), [
        'quantity' => 2,
        'line' => $key,
    ])->assertRedirect();

    $line = app(Cart::class)->items()[$key];

    expect($line['quantity'])->toBe(2)
        ->and(collect($line['pack'])->pluck('quantity', 'name')->all())->toBe([
            'ABC' => 10,
            'Ginja' => 20,
        ])
        ->and(app(Cart::class)->count())->toBe(60);
});

test('checkout stores the custom monthly mix', function () {
    Notification::fake();

    [$monthly, $ginja, $abc] = monthlyPackProducts();

    app(Cart::class)->add($monthly, 1, null, null, [
        ['product_id' => $abc->id, 'name' => 'ABC', 'slug' => 'abc', 'quantity' => 10],
        ['product_id' => $ginja->id, 'name' => 'Ginja', 'slug' => 'ginja', 'quantity' => 20],
    ]);

    $order = app(CreateCheckoutOrder::class)->handle(app(Cart::class), [
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'shipping_line1' => '12 Liberation Road',
        'shipping_city' => 'Accra',
        'shipping_region' => 'Greater Accra',
    ]);

    expect($order->items)->toHaveCount(1)
        ->and($order->items->first()->pack_contents)->toBe([
            ['product_id' => $abc->id, 'name' => 'ABC', 'slug' => 'abc', 'quantity' => 10],
            ['product_id' => $ginja->id, 'name' => 'Ginja', 'slug' => 'ginja', 'quantity' => 20],
        ])
        ->and($order->items->first()->unit_price)->toBe('550.00');
});

test('a custom monthly pack is packed as the chosen shots', function () {
    [$monthly, $ginja, $abc] = monthlyPackProducts();

    $order = Order::factory()->paid()->create(['paid_at' => now()]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $monthly->id,
        'product_name' => 'Wellth Monthly',
        'product_slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'quantity' => 1,
        'pack_contents' => [
            ['product_id' => $ginja->id, 'name' => 'Ginja', 'slug' => 'ginja', 'quantity' => 30],
        ],
    ]);

    $binary = app(PackingReport::class)->xlsx(Order::query()->whereKey($order->id));
    $temp = tempnam(sys_get_temp_dir(), 'packing-test-');
    file_put_contents($temp, $binary);
    $sheet = IOFactory::load($temp)->getActiveSheet();
    unlink($temp);

    expect($sheet->getCell('H4')->getValue())->toBe(30)
        ->and($sheet->getCell('I4')->getValue())->toBe('30 × Ginja');
});

test('feedback for a custom monthly pack offers only the chosen shots', function () {
    [$monthly, $ginja, $abc] = monthlyPackProducts();
    Product::factory()->create(['name' => 'Glow Getter', 'slug' => 'glow-getter']);

    $order = Order::factory()->delivered()->create([
        'feedback_token' => 'custommonthlyfeedbacktoken123456789',
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $monthly->id,
        'product_name' => 'Wellth Monthly',
        'product_slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'quantity' => 1,
        'pack_contents' => [
            ['product_id' => $abc->id, 'name' => 'ABC', 'slug' => 'abc', 'quantity' => 10],
            ['product_id' => $ginja->id, 'name' => 'Ginja', 'slug' => 'ginja', 'quantity' => 20],
        ],
    ]);

    $this->get(route('feedback.show', $order->feedback_token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('includes_bouquet', true)
            ->has('products', 2)
            ->where('products.0.name', 'ABC')
            ->where('products.1.name', 'Ginja')
        );
});

/**
 * @return array{0: Product, 1: Product, 2: Product}
 */
function monthlyPackProducts(): array
{
    $monthly = Product::factory()->create([
        'name' => 'Wellth Monthly',
        'slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'pack_units' => 30,
        'price' => 550,
        'ritual' => 'One shot a day.',
        'bottle_size' => '30 × 60ml',
    ]);
    $ginja = Product::factory()->create(['name' => 'Ginja', 'slug' => 'ginja', 'price' => 20]);
    $abc = Product::factory()->create(['name' => 'ABC', 'slug' => 'abc', 'price' => 20]);

    return [$monthly, $ginja, $abc];
}
