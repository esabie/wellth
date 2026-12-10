<?php

namespace App\Models;

use Database\Factories\WrappedLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'token',
    'customer_phone_normalized',
    'year',
    'invited_at',
])]
class WrappedLink extends Model
{
    /** @use HasFactory<WrappedLinkFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'invited_at' => 'datetime',
        ];
    }

    public function url(): string
    {
        return route('wrapped.show', $this->token);
    }
}
