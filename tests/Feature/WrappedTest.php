<?php

use App\Actions\EnsureWrappedLink;
use App\Actions\SendWrappedLink;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\WrappedLink;
use App\Notifications\WrappedLinkSmsNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use InvalidArgumentException;
use Livewire\Livewire;

function wrappedPath(string $phone): string
{
    $link = app(EnsureWrappedLink::class)->handle($phone, 2026);

    return route('wrapped.show', $link->token);
}

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-10 12:00:00');
});

test('a customer keeps one wrapped link for the year', function () {
    $first = app(EnsureWrappedLink::class)->handle('0244111222', 2026);
    $second = app(EnsureWrappedLink::class)->handle('+233 24 411 1222', 2026);

    expect($second->is($first))->toBeTrue()
        ->and(WrappedLink::query()->count())->toBe(1);
});

test('an unknown wrapped link is not found', function () {
    $this->get(route('wrapped.show', 'notareallink'))->assertNotFound();
});

test('wrapped story counts paid bottles from this year and opens the favorite', function () {
    $march = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2026-03-12 10:00:00',
    ]);
    OrderItem::factory()->create([
        'order_id' => $march->id,
        'product_name' => 'Ginja',
        'product_slug' => 'ginja',
        'quantity' => 10,
    ]);

    $november = Order::factory()->delivered()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '233244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2026-11-04 10:00:00',
    ]);
    OrderItem::factory()->create([
        'order_id' => $november->id,
        'product_name' => 'Wellth Bouquet',
        'product_slug' => 'weekly-shot-pack',
        'quantity' => 1,
    ]);

    $pending = Order::factory()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'status' => OrderStatus::Pending,
        'paid_at' => null,
    ]);
    OrderItem::factory()->create([
        'order_id' => $pending->id,
        'product_name' => 'Ruby Rush',
        'product_slug' => 'ruby-rush',
        'quantity' => 8,
    ]);

    $lastYear = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2025-08-01 10:00:00',
    ]);
    OrderItem::factory()->create([
        'order_id' => $lastYear->id,
        'product_name' => 'Glow Getter',
        'product_slug' => 'glow-getter',
        'quantity' => 20,
    ]);

    Order::factory()->paid()->create([
        'customer_name' => 'Kojo Owusu',
        'customer_phone' => '0200000000',
        'customer_phone_normalized' => '233200000000',
        'paid_at' => '2026-06-01 10:00:00',
    ]);

    $path = wrappedPath('024 411 1222');
    $messages = [];
    Log::listen(function (object $event) use (&$messages): void {
        $messages[] = $event->message;
    });

    $this->get($path)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Wrapped/Story')
            ->where('review.year', 2026)
            ->where('review.first_name', 'Ama')
            ->where('review.orders', 2)
            ->where('review.bottles', 22)
            ->where('review.favorite', 'Ginja')
            ->where('review.slides.0.title', 'Ama, this was your 2026.')
            ->where('review.slides.1.stat', '2')
            ->where('review.slides.2.stat', '22')
            ->where('review.slides.3.title', 'Ginja')
            ->where('review.slides.4.title', 'blends')
            ->where('review.slides.3.stat', '12 bottles')
            ->where('review.slides.3.image', '/images/formulas/ginger.jpg')
            ->where('review.slides.6.title', 'November was the one.')
            ->missing('review.phone')
        );

    expect($messages)->toBe(['Ama Mensah opened their 2026 year in review.']);
});

test('wrapped story counts 300ml drinks apart from 60ml shots', function () {
    Product::factory()->create([
        'name' => 'Cloudy Carrot',
        'slug' => 'cloudy-carrot',
        'bottle_size' => '300ml',
    ]);
    Product::factory()->create([
        'name' => 'Tigernut Drink',
        'slug' => 'tigernut-drink',
        'bottle_size' => '300ml',
    ]);

    $order = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0555111222',
        'customer_phone_normalized' => '233555111222',
        'paid_at' => '2026-07-01 10:00:00',
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Ginja',
        'product_slug' => 'ginja',
        'quantity' => 4,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Cloudy Carrot',
        'product_slug' => 'cloudy-carrot',
        'quantity' => 3,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Tigernut Drink',
        'product_slug' => 'tigernut-drink',
        'quantity' => 1,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Custom blend',
        'product_slug' => 'custom-blend',
        'quantity' => 2,
        'blend' => [
            ['slug' => 'ginger', 'name' => 'Ginger'],
        ],
    ]);

    $this->get(wrappedPath('0555111222'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('review.bottles', 4)
            ->where('review.favorite', 'Ginja')
            ->where('review.slides.2.key', 'bottles')
            ->where('review.slides.2.stat', '4')
            ->where('review.slides.2.body', '60ml. No mixer.')
            ->where('review.slides.3.key', 'large')
            ->where('review.slides.3.stat', '6')
            ->where('review.slides.3.kicker', 'Larger bottles')
            ->where('review.slides.3.body', 'Cloudy Carrot, Custom blend and Tigernut Drink. 300 millilitres each. Ginger led the custom blends.')
            ->where('review.slides.4.title', 'Ginja')
        );
});

test('a wrapped link with no paid order this year is not found', function () {
    $link = WrappedLink::factory()->create([
        'customer_phone_normalized' => '233244111222',
        'year' => 2026,
    ]);

    $this->get(route('wrapped.show', $link->token))->assertNotFound();
});

test('wrapped story ranks a 300ml bottle ahead of the same number of shots', function () {
    Product::factory()->create([
        'name' => 'Cloudy Carrot',
        'slug' => 'cloudy-carrot',
        'bottle_size' => '300ml',
    ]);

    foreach ([
        ['0201000001', 'Ama One', 'ginja', 'Ginja', 10],
        ['0201000002', 'Ama Two', 'ginja', 'Ginja', 8],
        ['0201000003', 'Ama Three', 'ginja', 'Ginja', 6],
        ['0201000004', 'Ama Carrot', 'cloudy-carrot', 'Cloudy Carrot', 1],
        ['0201000005', 'Ama Five', 'ginja', 'Ginja', 4],
        ['0201000006', 'Ama Six', 'ginja', 'Ginja', 1],
    ] as [$phone, $name, $slug, $product, $quantity]) {
        $order = Order::factory()->paid()->create([
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_phone_normalized' => '233'.substr($phone, 1),
            'paid_at' => '2026-06-01 10:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => $product,
            'product_slug' => $slug,
            'quantity' => $quantity,
        ]);
    }

    $this->get(wrappedPath('0201000004'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('review.slides.4.title', 'Top 5')
            ->where('review.slides.4.body', 'You took home more Wellth than almost anyone. Hold it.')
        );
});

test('wrapped story shows how close the next band is', function () {
    foreach ([40, 36, 32, 28, 22, 20, 12, 11, 10, 9, 8] as $index => $shots) {
        $phone = '020200'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
        $order = Order::factory()->paid()->create([
            'customer_name' => 'Buyer '.$shots,
            'customer_phone' => $phone,
            'customer_phone_normalized' => '233'.substr($phone, 1),
            'paid_at' => '2026-06-01 10:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Ginja',
            'product_slug' => 'ginja',
            'quantity' => $shots,
        ]);
    }

    $this->get(wrappedPath('0202000006'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('review.slides.5.title', 'Top 10')
            ->where('review.slides.5.body', '2 shots from the top 5. One more order could do it.')
        );
});

test('wrapped story leaves the leaderboard off when the next band is far away', function () {
    foreach ([100, 90, 80, 70, 60, 1] as $index => $shots) {
        $phone = '020300'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
        $order = Order::factory()->paid()->create([
            'customer_name' => 'Buyer '.$shots,
            'customer_phone' => $phone,
            'customer_phone_normalized' => '233'.substr($phone, 1),
            'paid_at' => '2026-06-01 10:00:00',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Ginja',
            'product_slug' => 'ginja',
            'quantity' => $shots,
        ]);
    }

    $this->get(wrappedPath('0203000006'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('review.slides.5.key', 'close')
            ->missing('review.slides.6')
        );
});

test('wrapped links are texted once per customer and reused on resend', function () {
    Notification::fake();
    config(['services.mnotify.api_key' => 'test-key']);

    $first = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2026-03-01 10:00:00',
    ]);
    OrderItem::factory()->create(['order_id' => $first->id, 'quantity' => 1]);

    $second = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2026-08-01 10:00:00',
    ]);
    OrderItem::factory()->create(['order_id' => $second->id, 'quantity' => 1]);

    Order::factory()->create([
        'customer_name' => 'Kojo Owusu',
        'customer_phone' => '0200000000',
        'customer_phone_normalized' => '233200000000',
        'status' => OrderStatus::Pending,
    ]);

    $this->artisan('wrapped:send-links', ['--dry-run' => true])
        ->expectsOutputToContain('0244111222')
        ->doesntExpectOutputToContain('0200000000')
        ->assertSuccessful();

    expect(WrappedLink::query()->count())->toBe(0);
    Notification::assertNothingSent();

    $sent = [];
    Log::listen(function (object $event) use (&$sent): void {
        if (str_starts_with($event->message, 'Queued wrapped link SMS')) {
            $sent[] = $event->message;
        }
    });

    $this->artisan('wrapped:send-links')->assertSuccessful();

    $link = WrappedLink::query()->where('customer_phone_normalized', '233244111222')->first();

    expect(WrappedLink::query()->count())->toBe(1)
        ->and($link)->not->toBeNull()
        ->and($link->invited_at)->not->toBeNull();

    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 1);
    expect($sent)->toBe([
        'Queued wrapped link SMS to Ama Mensah (233244111222): '.$link->url(),
    ]);
    Notification::assertSentOnDemand(
        WrappedLinkSmsNotification::class,
        function (WrappedLinkSmsNotification $notification, array $channels, object $notifiable) use ($link): bool {
            $message = $notification->toMnotify($notifiable);

            return $message === 'Hi Ama, your Wellth 2026 wrapped is ready. '.$link->url();
        },
    );

    $this->artisan('wrapped:send-links')->assertSuccessful();

    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 1);
    expect($link->fresh()->token)->toBe($link->token)
        ->and($sent)->toHaveCount(1);

    $this->artisan('wrapped:send-links', ['--resend' => true])->assertSuccessful();

    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 2);
    expect($sent)->toBe([
        'Queued wrapped link SMS to Ama Mensah (233244111222): '.$link->url(),
        'Queued wrapped link SMS (resend) to Ama Mensah (233244111222): '.$link->url(),
    ]);
    expect(WrappedLink::query()->count())->toBe(1);
});

test('an order page can text that customer their wrapped link', function () {
    Notification::fake();
    config(['services.mnotify.api_key' => 'test-key']);

    $admin = User::factory()->create();
    $order = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2026-06-01 10:00:00',
    ]);
    OrderItem::factory()->create(['order_id' => $order->id, 'quantity' => 1]);

    $this->actingAs($admin);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionVisible('sendWrappedLink')
        ->assertSee('Send wrapped link')
        ->callAction('sendWrappedLink');

    $link = WrappedLink::query()->first();

    expect($link)->not->toBeNull()
        ->and($link->customer_phone_normalized)->toBe('233244111222');

    Notification::assertSentOnDemand(WrappedLinkSmsNotification::class);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertSee('Resend wrapped link')
        ->assertSee($link->url());
});

test('wrapped link sending stops when sms is not configured', function () {
    config(['services.mnotify.api_key' => null]);

    $order = Order::factory()->paid()->create([
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => '233244111222',
        'paid_at' => '2026-06-01 10:00:00',
    ]);

    expect(fn () => app(SendWrappedLink::class)->handle($order))
        ->toThrow(InvalidArgumentException::class, 'SMS is not configured');
});
