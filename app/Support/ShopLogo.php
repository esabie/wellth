<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class ShopLogo
{
    public static function christmas(): bool
    {
        $now = CarbonImmutable::now('Africa/Accra');

        return $now->month === 12 || ($now->month === 1 && $now->day <= 6);
    }

    public static function path(string $tone = 'light'): string
    {
        if (self::christmas()) {
            return 'images/logo-christmas.png';
        }

        return $tone === 'dark' ? 'images/logo-dark.png' : 'images/logo.png';
    }

    public static function url(string $tone = 'light'): string
    {
        return VersionedAsset::url(self::path($tone));
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function size(string $tone = 'light'): array
    {
        $size = getimagesize(public_path(self::path($tone)));

        if ($size === false) {
            return [640, 560];
        }

        return [$size[0], $size[1]];
    }
}
