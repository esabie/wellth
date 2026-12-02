<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class MonthlyPack
{
    /**
     * Active single shots a customer can put in a custom monthly pack.
     *
     * @return Collection<int, Product>
     */
    public function shots(): Collection
    {
        return Product::query()
            ->active()
            ->with('category:id,name,slug')
            ->ordered()
            ->get()
            ->filter(fn (Product $product): bool => $product->isSelectableShot())
            ->values();
    }

    /**
     * The fixed five-of-each mix, in shop order.
     *
     * @return list<array{name: string, quantity: int}>
     */
    public function standardContents(): array
    {
        $quantities = array_values(PackingReport::MONTHLY_FORMULAS);
        $products = Product::query()
            ->whereIn('slug', PackingReport::BOUQUET_PRODUCT_SLUGS)
            ->get()
            ->keyBy('slug');

        return collect(PackingReport::BOUQUET_PRODUCT_SLUGS)
            ->values()
            ->map(function (string $slug, int $index) use ($products, $quantities): ?array {
                $product = $products->get($slug);
                $quantity = $quantities[$index] ?? null;

                if ($product === null || $quantity === null) {
                    return null;
                }

                return [
                    'name' => $product->name,
                    'quantity' => $quantity,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  list<array{product_id?: mixed, quantity?: mixed}>  $rows
     * @return list<array{product_id: int, name: string, slug: string, quantity: int}>
     */
    public function selection(array $rows, int $bottleCount): array
    {
        $shots = $this->shots()->keyBy('id');
        /** @var array<int, int> $quantities */
        $quantities = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Choose shots that add up to '.$bottleCount.' bottles.');
            }

            $productId = (int) ($row['product_id'] ?? 0);
            $quantity = (int) ($row['quantity'] ?? 0);

            if ($quantity < 1) {
                continue;
            }

            if (! $shots->has($productId)) {
                throw new InvalidArgumentException('One of those shots is not available for this pack.');
            }

            $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
        }

        if (array_sum($quantities) !== $bottleCount) {
            throw new InvalidArgumentException('Choose shots that add up to '.$bottleCount.' bottles.');
        }

        return collect($quantities)
            ->map(function (int $quantity, int $productId) use ($shots): array {
                /** @var Product $product */
                $product = $shots->get($productId);

                return [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'quantity' => $quantity,
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * @param  list<array{name?: string, quantity?: int}>|null  $selection
     */
    public function label(?array $selection): ?string
    {
        if ($selection === null || $selection === []) {
            return null;
        }

        $label = collect($selection)
            ->filter(fn (mixed $row): bool => is_array($row)
                && (int) ($row['quantity'] ?? 0) > 0
                && filled($row['name'] ?? null))
            ->map(fn (array $row): string => ((int) $row['quantity']).' × '.$row['name'])
            ->implode(', ');

        return $label === '' ? null : $label;
    }
}
