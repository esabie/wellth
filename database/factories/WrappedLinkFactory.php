<?php

namespace Database\Factories;

use App\Models\WrappedLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WrappedLink>
 */
class WrappedLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => Str::lower(Str::random(10)),
            'customer_phone_normalized' => '233'.fake()->unique()->numerify('#########'),
            'year' => (int) now()->year,
            'invited_at' => null,
        ];
    }
}
