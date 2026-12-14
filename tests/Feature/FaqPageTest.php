<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('faqs page renders the accordion content', function () {
    $this->get(route('faqs'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Faq')
            ->has('faqs', 11)
            ->where('faqs.9.question', 'Do you sell tigernut?')
            ->where('faqs.9.answer', fn (string $answer): bool => str_contains($answer, 'wellthgh.com/shop/tigernut-drink'))
            ->where('faqs.0.question', 'What is Wellth?')
            ->where('faqs.1.question', 'Are your shots 100% natural?')
            ->where('faqs.6.question', 'Is there a minimum purchase limit?')
            ->where('faqs.6.answer', fn (string $answer): bool => str_contains($answer, 'minimum of 10')
                && str_contains($answer, 'from 1 bottle'))
        );
});

test('footer faqs route is available', function () {
    $this->get('/faqs')->assertOk();
});
