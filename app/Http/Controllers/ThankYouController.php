<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class ThankYouController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('ThankYou', [
            'note' => $this->note(),
        ]);
    }

    /**
     * @return array{
     *     lines: list<list<array{text: string, style: string}>>,
     *     close: string
     * }
     */
    private function note(): array
    {
        return [
            'lines' => [
                [
                    ['text' => 'If you', 'style' => 'serif'],
                    ['text' => 'made space', 'style' => 'script'],
                    ['text' => 'in', 'style' => 'serif'],
                ],
                [
                    ['text' => 'your', 'style' => 'serif'],
                    ['text' => 'budget', 'style' => 'script'],
                    ['text' => 'for', 'style' => 'serif'],
                ],
                [
                    ['text' => 'Wellth this year.', 'style' => 'serif'],
                ],
            ],
            'close' => 'thank you.',
        ];
    }
}
