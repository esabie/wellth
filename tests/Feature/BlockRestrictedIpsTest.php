<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the blocked ip is forbidden on the shop', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get(route('shop.index'))
        ->assertForbidden();
});

test('the blocked ip forwarded by a proxy is forbidden on the shop', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeader('X-Forwarded-For', '34.34.254.18')
        ->get(route('shop.index'))
        ->assertForbidden();
});

test('the blocked ip is forbidden on hq login', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get('/hq/login')
        ->assertForbidden();
});

test('the blocked ip is forbidden on the health check', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '34.34.254.18'])
        ->get('/up')
        ->assertForbidden();
});

test('the blocked ip is forbidden on the paystack webhook', function () {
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
