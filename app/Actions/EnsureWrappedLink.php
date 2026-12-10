<?php

namespace App\Actions;

use App\Models\WrappedLink;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class EnsureWrappedLink
{
    public const TOKEN_LENGTH = 10;

    public function handle(string $phone, int $year): WrappedLink
    {
        $normalized = PhoneNumber::normalize($phone);

        if (strlen($normalized) < 10) {
            throw new InvalidArgumentException('A wrapped link needs a full phone number.');
        }

        $existing = WrappedLink::query()
            ->where('customer_phone_normalized', $normalized)
            ->where('year', $year)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        do {
            $token = Str::lower(Str::random(self::TOKEN_LENGTH));
        } while (WrappedLink::query()->where('token', $token)->exists());

        $link = WrappedLink::query()->create([
            'token' => $token,
            'customer_phone_normalized' => $normalized,
            'year' => $year,
        ]);

        Log::info("Created wrapped link for {$normalized} in {$year}.");

        return $link;
    }
}
