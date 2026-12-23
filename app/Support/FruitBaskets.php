<?php

namespace App\Support;

use App\Models\Product;
use InvalidArgumentException;

class FruitBaskets
{
    public const SLUG = 'fruit-basket';

    public const SKU = 'WL-FRUIT-BASKET';

    /**
     * @return list<array{slug: string, name: string, price: string, ingredients: list<string>}>
     */
    public static function defaults(): array
    {
        return [
            [
                'slug' => 'flourish',
                'name' => 'Flourish',
                'price' => '400.00',
                'ingredients' => [
                    'Oranges',
                    'Clementines',
                    'Kiwis',
                    'Grapes',
                    'Starfruits',
                    'Apples',
                    'Pawpaw',
                ],
            ],
            [
                'slug' => 'bloom',
                'name' => 'Bloom',
                'price' => '500.00',
                'ingredients' => [
                    'Oranges',
                    'Clementines',
                    'Kiwis',
                    'Grapes',
                    'Starfruits',
                    'Mangoes',
                    'Bananas',
                    'Apples',
                    'Pawpaw',
                    'Pineapples',
                ],
            ],
            [
                'slug' => 'vine',
                'name' => 'Vine',
                'price' => '600.00',
                'ingredients' => [
                    'Oranges',
                    'Clementines',
                    'Kiwis',
                    'Grapes',
                    'Starfruits',
                    'Strawberries',
                    'Apples',
                    'Lemons',
                    '3 fresh roses and gypsophila',
                ],
            ],
            [
                'slug' => 'blossom',
                'name' => 'Blossom',
                'price' => '650.00',
                'ingredients' => [
                    'Oranges',
                    'Clementines',
                    'Kiwis',
                    'Grapes',
                    'Starfruits',
                    'Mangoes',
                    'Bananas',
                    'Apples',
                    'Lemons',
                    'Pineapples',
                    'Pawpaw',
                    'Watermelon',
                ],
            ],
            [
                'slug' => 'eden',
                'name' => 'Eden',
                'price' => '1500.00',
                'ingredients' => [
                    'Oranges',
                    'Clementines',
                    'Kiwis',
                    'Grapes',
                    'Starfruits',
                    'Mangoes',
                    'Bananas',
                    'Apples',
                    'Lemons',
                    'Pineapples',
                    'Pawpaw',
                    'Watermelon',
                    'Strawberries',
                ],
            ],
        ];
    }

    /**
     * @return list<array{slug: string, name: string, price: string, ingredients: list<string>}>
     */
    public function types(Product $product): array
    {
        $stored = $this->normalize($product->basket_types);

        if ($stored !== []) {
            return $stored;
        }

        return $product->slug === self::SLUG ? self::defaults() : [];
    }

    /**
     * @return array{slug: string, name: string, price: string, ingredients: list<string>}|null
     */
    public function find(Product $product, ?string $slug): ?array
    {
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        foreach ($this->types($product) as $type) {
            if ($type['slug'] === $slug) {
                return $type;
            }
        }

        return null;
    }

    public function startingPrice(Product $product): string
    {
        $prices = collect($this->types($product))
            ->pluck('price')
            ->filter()
            ->map(fn (mixed $price): string => number_format((float) $price, 2, '.', ''));

        if ($prices->isEmpty()) {
            return number_format((float) $product->price, 2, '.', '');
        }

        return $prices->sort()->first() ?? number_format((float) $product->price, 2, '.', '');
    }

    /**
     * @return array{slug: string, name: string, price: string, ingredients: list<string>}
     */
    public function require(Product $product, mixed $slug): array
    {
        $type = $this->find($product, is_string($slug) ? $slug : null);

        if ($type === null) {
            throw new InvalidArgumentException('Please choose a basket type before adding Wellth Fruit Basket.');
        }

        return $type;
    }

    /**
     * @return list<array{slug: string, name: string, price: string, ingredients: list<string>}>
     */
    private function normalize(mixed $types): array
    {
        if (! is_array($types)) {
            return [];
        }

        return collect($types)
            ->map(function (mixed $type): ?array {
                if (! is_array($type)) {
                    return null;
                }

                $name = trim((string) ($type['name'] ?? ''));
                $slug = trim((string) ($type['slug'] ?? ''));
                $price = $type['price'] ?? null;

                if ($name === '' || $slug === '' || ! is_numeric($price)) {
                    return null;
                }

                $ingredients = collect($type['ingredients'] ?? [])
                    ->map(function (mixed $ingredient): string {
                        if (is_array($ingredient)) {
                            $ingredient = $ingredient['ingredient'] ?? $ingredient['name'] ?? '';
                        }

                        return trim((string) $ingredient);
                    })
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                return [
                    'slug' => $slug,
                    'name' => $name,
                    'price' => number_format((float) $price, 2, '.', ''),
                    'ingredients' => $ingredients,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
