<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the hq login page shows christmas lights and jingle bells controls', function () {
    $this->get('/hq/login')
        ->assertOk()
        ->assertSee('hq-christmas-decor', false)
        ->assertSee('christmas-bulb', false)
        ->assertSee('christmas-hat', false)
        ->assertSee('data-christmas-music', false)
        ->assertSee('/audio/jingle-bells.mp3', false)
        ->assertSee('Kevin MacLeod');
});

test('the hq dashboard shows christmas lights and jingle bells controls', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/hq')
        ->assertOk()
        ->assertSee('hq-christmas-decor', false)
        ->assertSee('christmas-bulb', false)
        ->assertSee('christmas-hat', false)
        ->assertSee('data-christmas-music', false)
        ->assertSee('/audio/jingle-bells.mp3', false)
        ->assertSee('Kevin MacLeod');
});
