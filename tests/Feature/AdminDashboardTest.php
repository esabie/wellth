<?php

use App\Enums\OrderStatus;
use App\Filament\Pages\PackingList;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\ShopStatsOverview;
use App\Models\LoyaltyWallet;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\PackingReport;
use App\Support\PhoneNumber;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the admin dashboard loads shop widgets instead of the filament defaults', function () {
    Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'total' => '200.00',
        'paid_at' => now(),
    ]);

    Order::factory()->create([
        'status' => OrderStatus::AwaitingConfirmation,
        'customer_name' => 'Kojo Asante',
        'total' => '150.00',
    ]);

    LoyaltyWallet::factory()->withBalance(40)->create([
        'phone_normalized' => PhoneNumber::normalize('0244111222'),
    ]);

    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertSee('Today')
        ->assertSee('This week')
        ->assertSee('This month')
        ->assertSee('justify-content:flex-end', false)
        ->assertSee('max-width: 639px', false)
        ->assertSee('Paid this week')
        ->assertSee('Awaiting confirmation')
        ->assertSee('Products purchased')
        ->assertDontSee('Pending payment')
        ->assertSee('Loyalty points open')
        ->assertSee('Paid sales')
        ->assertSee('Latest orders')
        ->assertSee('Ama Mensah')
        ->assertDontSee('Documentation')
        ->assertDontSee('Welcome,');
});

test('shop stats overview counts products from paid orders only', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    $paid = Order::factory()->paid()->create([
        'total' => '200.00',
        'paid_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $paid->id,
        'quantity' => 10,
    ]);

    $shipped = Order::factory()->shipped()->create();
    OrderItem::factory()->create([
        'order_id' => $shipped->id,
        'quantity' => 2,
    ]);

    $pending = Order::factory()->create([
        'status' => OrderStatus::Pending,
    ]);
    OrderItem::factory()->create([
        'order_id' => $pending->id,
        'quantity' => 7,
    ]);

    Order::factory()->create([
        'status' => OrderStatus::AwaitingConfirmation,
    ]);

    LoyaltyWallet::factory()->withBalance(25)->create();

    Livewire::test(ShopStatsOverview::class)
        ->assertOk()
        ->assertSee('Products purchased')
        ->assertSee('12')
        ->assertSee('Awaiting confirmation')
        ->assertSee('25')
        ->assertDontSee('Pending payment');
});

test('paid revenue and products purchased follow the same period', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    $today = Order::factory()->paid()->create([
        'total' => '100.00',
        'paid_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $today->id,
        'quantity' => 11,
    ]);

    $earlierThisWeek = Order::factory()->paid()->create([
        'total' => '50.00',
        'paid_at' => now()->startOfWeek()->addDay(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $earlierThisWeek->id,
        'quantity' => 22,
    ]);

    $earlierThisMonth = Order::factory()->paid()->create([
        'total' => '80.00',
        'paid_at' => now()->startOfMonth(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $earlierThisMonth->id,
        'quantity' => 33,
    ]);

    $lastMonth = Order::factory()->paid()->create([
        'total' => '90.00',
        'paid_at' => now()->subMonth(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $lastMonth->id,
        'quantity' => 44,
    ]);

    Livewire::test(ShopStatsOverview::class)
        ->assertSee('Paid this week')
        ->assertSee('150.00')
        ->assertSee('33')
        ->call('setPeriod', 'today')
        ->assertSee('Paid today')
        ->assertSee('100.00')
        ->assertSee('11')
        ->assertDontSee('Paid this week')
        ->call('setPeriod', 'month')
        ->assertSee('Paid this month')
        ->assertSee('230.00')
        ->assertSee('66');
});

test('the packing list download breaks paid orders down by formula', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    $paid = Order::factory()->paid()->create([
        'uuid' => 'WLPACK001',
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'shipping_city' => 'Accra',
        'paid_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $paid->id,
        'product_name' => 'Ginja',
        'product_slug' => 'ginja',
        'quantity' => 4,
    ]);
    OrderItem::factory()->create([
        'order_id' => $paid->id,
        'product_name' => 'Wellth Bouquet',
        'product_slug' => PackingReport::BOUQUET_SLUG,
        'quantity' => 1,
    ]);

    $pending = Order::factory()->create([
        'status' => OrderStatus::Pending,
        'customer_name' => 'Kojo Asante',
    ]);
    OrderItem::factory()->create([
        'order_id' => $pending->id,
        'product_name' => 'Ruby Rush',
        'product_slug' => 'ruby-rush',
        'quantity' => 9,
    ]);

    $earlierThisMonth = Order::factory()->paid()->create([
        'uuid' => 'WLPACK002',
        'customer_name' => 'Efua Boateng',
        'paid_at' => now()->startOfMonth(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $earlierThisMonth->id,
        'product_name' => 'Belly Reset',
        'product_slug' => 'belly-reset',
        'quantity' => 8,
    ]);

    $delivered = Order::factory()->delivered()->create([
        'uuid' => 'WLPACK003',
        'customer_name' => 'Yaw Mensah',
        'paid_at' => now(),
        'delivered_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $delivered->id,
        'product_name' => 'Ruby Rush',
        'product_slug' => 'ruby-rush',
        'quantity' => 5,
    ]);

    $afterTheRange = Order::factory()->paid()->create([
        'uuid' => 'WLPACK004',
        'customer_name' => 'Akua Owusu',
        'paid_at' => Carbon::parse('2026-10-20'),
    ]);
    OrderItem::factory()->create([
        'order_id' => $afterTheRange->id,
        'product_name' => 'Glow Getter',
        'product_slug' => 'glow-getter',
        'quantity' => 3,
    ]);

    $component = Livewire::withQueryParams([
        'starts_on' => '2026-10-12',
        'ends_on' => '2026-10-14',
    ])->test(PackingList::class)
        ->assertSee('Ama Mensah')
        ->assertSee('Ginja')
        ->assertSee('Bottles to pack')
        ->assertDontSee('Kojo Asante')
        ->assertDontSee('Yaw Mensah')
        ->assertDontSee('Akua Owusu');

    $response = $component->instance()->mountAction('download');

    ob_start();
    $response->sendContent();
    $xlsx = ob_get_clean();

    $temp = tempnam(sys_get_temp_dir(), 'packing-test-');
    file_put_contents($temp, $xlsx);
    $sheet = IOFactory::load($temp)->getActiveSheet();
    unlink($temp);

    $flat = collect($sheet->rangeToArray('A1:I20', null, true, false, false))
        ->flatten()
        ->filter(fn (mixed $value): bool => filled($value))
        ->values();

    expect($response->headers->get('content-disposition'))
        ->toContain('wellth-packing-2026-10-12-to-2026-10-14.xlsx')
        ->and($response->headers->get('content-type'))
        ->toContain('spreadsheetml.sheet')
        ->and($sheet->getCell('A1')->getValue())->toBe('WELLTH PACKING LIST')
        ->and($sheet->getCell('A2')->getValue())->toContain('12 Oct 2026')
        ->and($sheet->getCell('A2')->getValue())->toContain('14 Oct 2026')
        ->and($sheet->getCell('A3')->getValue())->toBe('Order')
        ->and($sheet->getCell('H3')->getValue())->toBe('Bottles')
        ->and($sheet->getCell('A4')->getValue())->toBe('WLPACK001')
        ->and($sheet->getCell('B4')->getValue())->toBe('Ama Mensah')
        ->and($sheet->getCell('F4')->getValue())->toBe('Ginja')
        ->and($sheet->getCell('G4')->getValue())->toBe(4)
        ->and($sheet->getCell('H4')->getValue())->toBe(4)
        ->and($sheet->getCell('I4')->getValue())->toBe('4 × Ginja')
        ->and($sheet->getCell('F5')->getValue())->toBe('Wellth Bouquet')
        ->and($sheet->getCell('G5')->getValue())->toBe(1)
        ->and($sheet->getCell('H5')->getValue())->toBe(12)
        ->and($sheet->getCell('I5')->getValue())->toContain('2 × Ginja, 2 × Glow Getter')
        ->and($sheet->getCell('A7')->getValue())->toBe('Products')
        ->and($sheet->getCell('B7')->getValue())->toBe('Bottles to pack')
        ->and($sheet->getCell('A11')->getValue())->toBe('Ginja')
        ->and($sheet->getCell('B11')->getValue())->toBe(6)
        ->and($flat)->not->toContain('Kojo Asante')
        ->and($flat)->not->toContain('WLPACK002')
        ->and($flat)->not->toContain('WLPACK003')
        ->and($flat)->not->toContain('Yaw Mensah')
        ->and($flat)->not->toContain('WLPACK004')
        ->and($flat)->not->toContain('Akua Owusu');
});

test('a monthly subscription counts thirty bottles on the packing list', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    $order = Order::factory()->paid()->create([
        'uuid' => 'WLPACK030',
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'shipping_city' => 'Accra',
        'paid_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Wellth Monthly',
        'product_slug' => Product::MONTHLY_SUBSCRIPTION_SLUG,
        'quantity' => 1,
    ]);

    $component = Livewire::withQueryParams([
        'starts_on' => '2026-10-14',
        'ends_on' => '2026-10-14',
    ])->test(PackingList::class)
        ->assertSee('Wellth Monthly');

    $response = $component->instance()->mountAction('download');

    ob_start();
    $response->sendContent();
    $xlsx = ob_get_clean();

    $temp = tempnam(sys_get_temp_dir(), 'packing-test-');
    file_put_contents($temp, $xlsx);
    $sheet = IOFactory::load($temp)->getActiveSheet();
    unlink($temp);

    expect($sheet->getCell('F4')->getValue())->toBe('Wellth Monthly')
        ->and($sheet->getCell('G4')->getValue())->toBe(1)
        ->and($sheet->getCell('H4')->getValue())->toBe(30)
        ->and($sheet->getCell('I4')->getValue())->toContain('5 × Ginja')
        ->and($sheet->getCell('I4')->getValue())->toContain('5 × ABC');
});

test('orders chart and latest orders widgets render', function () {
    Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'paid_at' => now(),
    ]);

    Livewire::test(OrdersChart::class)->assertOk();

    Livewire::test(LatestOrders::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Order::all());
});
