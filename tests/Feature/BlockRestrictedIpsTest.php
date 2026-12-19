<?php

use App\Notifications\BlockedIpAccessSmsNotification;
use App\Notifications\Channels\MnotifyChannel;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('the blocked ip is forbidden on the shop', function () {
    Notification::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();
});

test('the blocked ip forwarded by a proxy is forbidden on the shop', function () {
    Notification::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeader('X-Forwarded-For', '34.34.254.18')
        ->get(route('shop.index'))
        ->assertForbidden();
});

test('the blocked ip is forbidden on hq login', function () {
    Notification::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get('/hq/login')
        ->assertForbidden();
});

test('the blocked ip is forbidden on the health check', function () {
    Notification::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get('/up')
        ->assertForbidden();
});

test('the blocked ip is forbidden on the paystack webhook', function () {
    Notification::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->post('/webhooks/paystack')
        ->assertForbidden();
});

test('another ip can open the shop', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->get(route('shop.index'))
        ->assertOk();
});

test('another ip can open hq login', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->get('/hq/login')
        ->assertOk();
});

test('a blocked ip attempt sends an sms alert to the configured phone', function () {
    Notification::fake();

    config([
        'services.mnotify.api_key' => 'test-mnotify-key',
        'shop.blocked_ip_alert_phone' => '0201854694',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();

    Notification::assertSentOnDemand(
        BlockedIpAccessSmsNotification::class,
        function (BlockedIpAccessSmsNotification $notification, array $channels, object $notifiable): bool {
            return $notifiable->routes[MnotifyChannel::class] === PhoneNumber::forSms('0201854694')
                && $notification->ip === '34.34.254.18'
                && $notification->path === '/shop'
                && $notification->toMnotify($notifiable) === 'Wellth blocked 34.34.254.18 from accessing /shop.'
                && in_array(MnotifyChannel::class, $channels, true);
        },
    );
});

test('a second blocked ip attempt during the cooldown does not send another sms', function () {
    Notification::fake();

    config([
        'services.mnotify.api_key' => 'test-mnotify-key',
        'shop.blocked_ip_alert_phone' => '0201854694',
        'shop.blocked_ip_alert_cooldown_minutes' => 15,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get('/hq/login')
        ->assertForbidden();

    Notification::assertSentOnDemandTimes(BlockedIpAccessSmsNotification::class, 1);
});

test('a blocked ip attempt after the cooldown sends another sms alert', function () {
    Notification::fake();

    config([
        'services.mnotify.api_key' => 'test-mnotify-key',
        'shop.blocked_ip_alert_phone' => '0201854694',
        'shop.blocked_ip_alert_cooldown_minutes' => 15,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();

    $this->travel(16)->minutes();

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();

    Notification::assertSentOnDemandTimes(BlockedIpAccessSmsNotification::class, 2);
});

test('an allowed ip does not send a blocked ip sms alert', function () {
    Notification::fake();

    config([
        'services.mnotify.api_key' => 'test-mnotify-key',
        'shop.blocked_ip_alert_phone' => '0201854694',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->get(route('shop.index'))
        ->assertOk();

    Notification::assertNothingSent();
});

test('a blocked ip is still forbidden when sms is not configured', function () {
    Notification::fake();

    config([
        'services.mnotify.api_key' => null,
        'shop.blocked_ip_alert_phone' => '0201854694',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();

    Notification::assertNothingSent();
});
