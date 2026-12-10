<?php

use App\Filament\Pages\ListCustomers;
use App\Filament\Pages\ListReferrers;
use App\Filament\Pages\Users;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\WrappedLink;
use App\Notifications\WrappedLinkSmsNotification;
use App\Support\PhoneNumber;
use App\Support\ShopPeople;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['name' => 'Ops Admin']));
});

test('the users hub shows wellth people segments with counts', function () {
    Order::factory()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
    ]);
    Order::factory()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
    ]);
    Order::factory()->create([
        'customer_name' => 'Kojo Asante',
        'customer_phone' => '0200000111',
        'customer_phone_normalized' => PhoneNumber::normalize('0200000111'),
    ]);

    PromoCode::factory()->create([
        'referrer_phone' => '0555000111',
        'referrer_name' => 'Efua Referrer',
    ]);

    Livewire::test(Users::class)
        ->assertOk()
        ->assertSee('Customers')
        ->assertSee('Loyalty wallets')
        ->assertSee('Referrers')
        ->assertSee('Admin users')
        ->assertSee('Open list →');

    expect(app(ShopPeople::class)->customerCount())->toBe(2)
        ->and(app(ShopPeople::class)->referrerCount())->toBe(1)
        ->and(app(ShopPeople::class)->adminCount())->toBe(1);
});

test('admins can list unique customers from orders', function () {
    Order::factory()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
        'total' => '100.00',
    ]);
    Order::factory()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
        'total' => '50.00',
    ]);

    Livewire::test(ListCustomers::class)
        ->assertOk()
        ->assertSee('Ama Mensah')
        ->assertSee('0244111222')
        ->assertSee('Paid customers')
        ->assertCountTableRecords(1);
});

test('paid customers are shoppers with a confirmed payment', function () {
    Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
    ]);
    Order::factory()->shipped()->create([
        'customer_name' => 'Efua Boateng',
        'customer_phone' => '0555121212',
        'customer_phone_normalized' => PhoneNumber::normalize('0555121212'),
    ]);
    Order::factory()->create([
        'customer_name' => 'Kojo Asante',
        'customer_phone' => '0200000111',
        'customer_phone_normalized' => PhoneNumber::normalize('0200000111'),
    ]);

    Livewire::test(ListCustomers::class)
        ->assertOk()
        ->assertCountTableRecords(3)
        ->set('customerList', 'paid')
        ->assertCountTableRecords(2)
        ->assertSee('Ama Mensah')
        ->assertSee('Efua Boateng')
        ->assertDontSee('Kojo Asante');
});

test('admins can list unique referrers from promo codes', function () {
    PromoCode::factory()->create([
        'code' => 'AMA10',
        'referrer_phone' => '0555000111',
        'referrer_name' => 'Efua Referrer',
    ]);
    PromoCode::factory()->create([
        'code' => 'AMA20',
        'referrer_phone' => '0555000111',
        'referrer_name' => 'Efua Referrer',
    ]);

    Livewire::test(ListReferrers::class)
        ->assertOk()
        ->assertSee('Efua Referrer')
        ->assertSee('0555000111')
        ->assertCountTableRecords(1);
});

test('admins can manage staff accounts from the users hub', function () {
    Livewire::test(ManageUsers::class)
        ->assertOk()
        ->assertSee('Ops Admin')
        ->callAction('create', [
            'name' => 'New Admin',
            'email' => 'new-admin@wellth.test',
            'password' => 'password',
        ])
        ->assertHasNoActionErrors();

    expect(User::query()->where('email', 'new-admin@wellth.test')->exists())->toBeTrue();
});

test('admins can text one customer their wrapped link from the customers list', function () {
    Notification::fake();
    config(['services.mnotify.api_key' => 'test-key']);
    $this->travelTo('2026-12-10 12:00:00');

    $paid = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
    ]);
    $pending = Order::factory()->create([
        'customer_name' => 'Kojo Asante',
        'customer_phone' => '0200000111',
        'customer_phone_normalized' => PhoneNumber::normalize('0200000111'),
    ]);

    Livewire::test(ListCustomers::class)
        ->assertTableActionVisible('sendWrappedLink', $paid)
        ->assertTableActionHidden('sendWrappedLink', $pending)
        ->assertSee('Not sent')
        ->callTableAction('sendWrappedLink', $paid)
        ->assertNotified('Wrapped links sent');

    $link = WrappedLink::query()->where('customer_phone_normalized', PhoneNumber::normalize('0244111222'))->first();

    expect($link)->not->toBeNull()
        ->and($link->invited_at)->not->toBeNull();

    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 1);
    Notification::assertSentOnDemand(
        WrappedLinkSmsNotification::class,
        function (WrappedLinkSmsNotification $notification, array $channels, object $notifiable) use ($link): bool {
            return $notification->toMnotify($notifiable) === 'Hi Ama, your Wellth 2026 wrapped is ready. '.$link->url();
        },
    );

    Livewire::test(ListCustomers::class)
        ->assertSee('Sent')
        ->assertSee('Resend wrapped link')
        ->callTableAction('sendWrappedLink', $paid)
        ->assertNotified('Wrapped links sent');

    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 2);
    expect(WrappedLink::query()->count())->toBe(1)
        ->and(WrappedLink::query()->first()->token)->toBe($link->token);
});

test('admins can text selected customers and everyone still waiting from the customers list', function () {
    Notification::fake();
    config(['services.mnotify.api_key' => 'test-key']);
    $this->travelTo('2026-12-10 12:00:00');

    $ama = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'customer_phone_normalized' => PhoneNumber::normalize('0244111222'),
    ]);
    Order::factory()->paid()->create([
        'customer_name' => 'Efua Boateng',
        'customer_phone' => '0555000222',
        'customer_phone_normalized' => PhoneNumber::normalize('0555000222'),
    ]);
    Order::factory()->create([
        'customer_name' => 'Kojo Asante',
        'customer_phone' => '0200000111',
        'customer_phone_normalized' => PhoneNumber::normalize('0200000111'),
    ]);

    Livewire::test(ListCustomers::class)
        ->callTableBulkAction('sendSelectedWrappedLinks', [$ama])
        ->assertNotified('Wrapped links sent');

    expect(WrappedLink::query()->whereNotNull('invited_at')->pluck('customer_phone_normalized')->all())
        ->toBe([PhoneNumber::normalize('0244111222')]);
    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 1);

    Livewire::test(ListCustomers::class)
        ->callAction('sendWrappedLinks')
        ->assertNotified('Wrapped links sent');

    expect(WrappedLink::query()->whereNotNull('invited_at')->orderBy('customer_phone_normalized')->pluck('customer_phone_normalized')->all())
        ->toBe([
            PhoneNumber::normalize('0244111222'),
            PhoneNumber::normalize('0555000222'),
        ]);
    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 2);

    Livewire::test(ListCustomers::class)
        ->callAction('sendWrappedLinks')
        ->assertNotified('No wrapped links sent');

    Notification::assertSentOnDemandTimes(WrappedLinkSmsNotification::class, 2);
});
