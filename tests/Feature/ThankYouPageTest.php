<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('thank you page renders the year-end note', function () {
    $this->get(route('thank-you'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ThankYou')
            ->where('note.close', 'thank you.')
            ->where('note.lines.0.0.text', 'If you')
            ->where('note.lines.0.1.text', 'made space')
            ->where('note.lines.0.1.style', 'script')
            ->where('note.lines.1.1.text', 'budget')
            ->where('note.lines.2.0.text', 'Wellth this year.')
            ->where('seo.title', 'Thank you · '.config('app.name'))
            ->where('seo.description', 'If you made space in your budget for Wellth this year, thank you.')
            ->where('seo.robots', 'index, follow')
        );
});
