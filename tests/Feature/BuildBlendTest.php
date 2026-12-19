<?php

use App\Enums\OrderStatus;
use App\Filament\Pages\BuildBlend;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Notifications\Channels\MnotifyChannel;
use App\Notifications\OrderPlacedAdminSmsNotification;
use App\Notifications\OrderPlacedCustomerSmsNotification;
use App\Support\BlendBottle;
use App\Support\PhoneNumber;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login when opening build a blend', function () {
    $this->get(BuildBlend::getUrl())
        ->assertRedirect(Filament::getLoginUrl());
});

test('admins see the ingredients around an empty bottle', function () {
    $this->actingAs(User::factory()->create());

    $this->get(BuildBlend::getUrl())
        ->assertOk()
        ->assertSee('Ginger')
        ->assertSee('Celery')
        ->assertSee('Watermelon')
        ->assertSee('Mango')
        ->assertSee('0ml / 300ml')
        ->assertSee('The bottle is empty.')
        ->assertSee('Add another blend')
        ->assertSee('Continue')
        ->assertDontSee('Customer name');
});

test('each pour adds 30ml and the eleventh pour does not fit', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(BuildBlend::class);

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'ginger');
    }

    $component->call('addPour', 'lemon')
        ->assertNotDispatched('blend-poured');

    expect($component->get('pours'))->toHaveCount(BlendBottle::maxPours())
        ->and($component->instance()->filledMl())->toBe(300)
        ->and($component->get('pours'))->each->toBe('ginger');
});

test('an unknown ingredient is refused', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(BuildBlend::class)
        ->call('addPour', 'unicorn')
        ->assertHasErrors(['pours'])
        ->assertSet('pours', []);
});

test('undo removes the last pour', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(BuildBlend::class)
        ->call('addPour', 'ginger')
        ->assertDispatched('blend-poured', color: '#e39b2b', land: '90%', full: false)
        ->call('addPour', 'lemon')
        ->call('undoPour')
        ->assertSet('pours', ['ginger']);
});

test('a bottle that is not full cannot continue to the customer', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(BuildBlend::class)
        ->call('addPour', 'ginger')
        ->call('continueOrder')
        ->assertHasErrors(['pours' => 'Finish this bottle or clear it before continuing.'])
        ->assertSet('showingCustomer', false)
        ->call('save')
        ->assertHasErrors(['pours' => 'Continue to the customer before saving.']);

    expect(Order::query()->count())->toBe(0);
});

test('a full bottle requires a customer name', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(BuildBlend::class);

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'pineapple');
    }

    $component
        ->call('continueOrder')
        ->set('customerPhone', '0244000111')
        ->set('shippingLine1', '12 Ring Road')
        ->set('shippingCity', 'Accra')
        ->set('blends.0.unitPrice', '80')
        ->call('save')
        ->assertHasErrors(['customerName' => 'Enter the customer name.']);

    expect(Order::query()->count())->toBe(0);
});

test('a full bottle requires a price above zero', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(BuildBlend::class);

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'pineapple');
    }

    $component
        ->call('continueOrder')
        ->set('customerName', 'Ama Mensah')
        ->set('customerPhone', '0244000111')
        ->set('shippingLine1', '12 Ring Road')
        ->set('shippingCity', 'Accra')
        ->set('blends.0.unitPrice', '0')
        ->call('save')
        ->assertHasErrors(['blends.0.unitPrice' => 'Enter a price above zero.']);

    expect(Order::query()->count())->toBe(0);
});

test('saving a full bottle texts the customer a payment link and does not text the admin', function () {
    Notification::fake();
    Event::fake([MessageLogged::class]);
    config(['services.mnotify.api_key' => 'test-mnotify-key']);

    $this->actingAs(User::factory()->create());

    $pours = [
        'ginger', 'ginger', 'ginger', 'ginger',
        'pineapple', 'pineapple', 'pineapple',
        'lemon', 'lemon', 'lemon',
    ];

    $component = Livewire::test(BuildBlend::class);

    foreach ($pours as $slug) {
        $component->call('addPour', $slug);
    }

    $component
        ->call('continueOrder')
        ->set('customerName', 'Ama Mensah')
        ->set('customerPhone', '0244000111')
        ->set('shippingLine1', '12 Ring Road')
        ->set('shippingCity', 'Accra')
        ->set('blends.0.quantity', 2)
        ->set('blends.0.unitPrice', '100')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(OrderResource::getUrl('view', ['record' => Order::query()->sole()]));

    $order = Order::query()->sole();
    $item = $order->items()->sole();

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->customer_name)->toBe('Ama Mensah')
        ->and($order->customer_phone)->toBe('0244000111')
        ->and($order->shipping_line1)->toBe('12 Ring Road')
        ->and($order->shipping_city)->toBe('Accra')
        ->and($order->total)->toBe('200.00')
        ->and($order->service_fee_amount)->toBe('0.00')
        ->and($item->product_id)->toBeNull()
        ->and($item->product_name)->toBe('Custom blend')
        ->and($item->quantity)->toBe(2)
        ->and($item->unit_price)->toBe('100.00')
        ->and($item->blend)->toHaveCount(10)
        ->and(app(BlendBottle::class)->describe($item->blend))->toBe('Ginger × 4, Pineapple × 3, Lemon × 3');

    Notification::assertSentOnDemand(
        OrderPlacedCustomerSmsNotification::class,
        fn (OrderPlacedCustomerSmsNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes[MnotifyChannel::class] === PhoneNumber::forSms('0244000111')
            && $notification->order->is($order)
            && in_array(MnotifyChannel::class, $channels, true),
    );

    Event::assertDispatched(
        MessageLogged::class,
        fn (MessageLogged $event): bool => $event->level === 'info'
            && $event->message === 'orders.customer_payment_sms_logged'
            && ($event->context['sent'] ?? null) === true
            && str_contains((string) ($event->context['body'] ?? ''), route('checkout.payment', $order)),
    );

    Notification::assertSentOnDemandTimes(OrderPlacedAdminSmsNotification::class, 0);
});

test('saving a blend order still succeeds when texting is not configured', function () {
    config(['services.mnotify.api_key' => null]);
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->create());

    $component = Livewire::test(BuildBlend::class);

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'lemon');
    }

    $component
        ->call('continueOrder')
        ->set('customerName', 'Ama Mensah')
        ->set('customerPhone', '0244000111')
        ->set('shippingLine1', '12 Ring Road')
        ->set('shippingCity', 'Accra')
        ->set('blends.0.unitPrice', '80')
        ->call('save')
        ->assertHasNoErrors();

    expect(Order::query()->count())->toBe(1);
});

test('adding another blend keeps the first drink and starts an empty bottle', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(BuildBlend::class);

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'ginger');
    }

    $component
        ->call('addAnotherBlend')
        ->assertSet('pours', [])
        ->assertSet('showingCustomer', false)
        ->assertDispatched('blend-reset');

    $blends = $component->get('blends');

    expect($blends)->toHaveCount(1)
        ->and($blends[0]['pours'])->each->toBe('ginger')
        ->and($blends[0]['quantity'])->toBe(1);
});

test('continuing after another blend saves both drinks on one order', function () {
    Notification::fake();
    config(['services.mnotify.api_key' => null]);

    $this->actingAs(User::factory()->create());

    $component = Livewire::test(BuildBlend::class);

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'ginger');
    }

    $component->call('addAnotherBlend');

    foreach (range(1, BlendBottle::maxPours()) as $ignored) {
        $component->call('addPour', 'lemon');
    }

    $component
        ->call('continueOrder')
        ->assertSet('showingCustomer', true)
        ->set('customerName', 'Ama Mensah')
        ->set('customerPhone', '0244000111')
        ->set('shippingLine1', '12 Ring Road')
        ->set('shippingCity', 'Accra')
        ->set('blends.0.quantity', 2)
        ->set('blends.0.unitPrice', '100')
        ->set('blends.1.quantity', 1)
        ->set('blends.1.unitPrice', '80')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(OrderResource::getUrl('view', ['record' => Order::query()->sole()]));

    $order = Order::query()->sole();
    $items = $order->items()->get();

    expect($order->total)->toBe('280.00')
        ->and($items)->toHaveCount(2)
        ->and($items[0]->product_name)->toBe('Custom blend')
        ->and($items[0]->quantity)->toBe(2)
        ->and($items[0]->unit_price)->toBe('100.00')
        ->and($items[0]->line_total)->toBe('200.00')
        ->and(app(BlendBottle::class)->describe($items[0]->blend))->toBe('Ginger × 10')
        ->and($items[1]->quantity)->toBe(1)
        ->and($items[1]->unit_price)->toBe('80.00')
        ->and($items[1]->line_total)->toBe('80.00')
        ->and(app(BlendBottle::class)->describe($items[1]->blend))->toBe('Lemon × 10');
});
