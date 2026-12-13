<?php

namespace App\Support;

use InvalidArgumentException;

class BlendIngredients
{
    /**
     * Kitchen ingredients for a custom 300ml blend. Colours are the pours in the bottle.
     *
     * @return list<array{slug: string, name: string, color: string}>
     */
    public function all(): array
    {
        return [
            ['slug' => 'ginger', 'name' => 'Ginger', 'color' => '#e39b2b'],
            ['slug' => 'lemon', 'name' => 'Lemon', 'color' => '#f2d338'],
            ['slug' => 'cayenne', 'name' => 'Cayenne', 'color' => '#c0392b'],
            ['slug' => 'coconut-water', 'name' => 'Coconut water', 'color' => '#efe6d2'],
            ['slug' => 'carrot', 'name' => 'Carrot', 'color' => '#e67e22'],
            ['slug' => 'turmeric', 'name' => 'Turmeric', 'color' => '#d4a017'],
            ['slug' => 'clementine', 'name' => 'Clementine', 'color' => '#f5a623'],
            ['slug' => 'beetroot', 'name' => 'Beetroot', 'color' => '#7b1e3a'],
            ['slug' => 'orange', 'name' => 'Orange', 'color' => '#f08a24'],
            ['slug' => 'pomegranate', 'name' => 'Pomegranate', 'color' => '#a32040'],
            ['slug' => 'apple', 'name' => 'Apple', 'color' => '#c5d86d'],
            ['slug' => 'cucumber', 'name' => 'Cucumber', 'color' => '#7dcea0'],
            ['slug' => 'mint', 'name' => 'Mint', 'color' => '#2faf78'],
            ['slug' => 'pineapple', 'name' => 'Pineapple', 'color' => '#f4d35e'],
            ['slug' => 'celery', 'name' => 'Celery', 'color' => '#8fbc6b'],
            ['slug' => 'watermelon', 'name' => 'Watermelon', 'color' => '#f25d73'],
            ['slug' => 'mango', 'name' => 'Mango', 'color' => '#ff9f1c'],
        ];
    }

    /**
     * @return array{slug: string, name: string, color: string}|null
     */
    public function find(string $slug): ?array
    {
        foreach ($this->all() as $ingredient) {
            if ($ingredient['slug'] === $slug) {
                return $ingredient;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $slugs
     * @return list<array{slug: string, name: string}>
     */
    public function storedPours(array $slugs): array
    {
        $stored = [];

        foreach ($slugs as $slug) {
            $ingredient = $this->find($slug);

            if ($ingredient === null) {
                throw new InvalidArgumentException('That ingredient is not on the list.');
            }

            $stored[] = [
                'slug' => $ingredient['slug'],
                'name' => $ingredient['name'],
            ];
        }

        return $stored;
    }
}
