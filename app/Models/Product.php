<?php

namespace App\Models;

use App\Enums\ProductTag;
use App\Support\FormulaCatalog;
use App\Support\FruitBaskets;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'sku',
    'short_description',
    'bottle_size',
    'pack_units',
    'chooses_pack',
    'description',
    'taste',
    'ritual',
    'highlights',
    'ingredients',
    'basket_types',
    'price',
    'compare_at_price',
    'image_path',
    'stock_quantity',
    'stock_with_ginger',
    'stock_without_ginger',
    'is_active',
    'tags',
    'sort_order',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const CLOUDY_CARROT_SLUG = 'cloudy-carrot';

    public const TIGERNUT_SLUG = 'tigernut-drink';

    public const MONTHLY_SUBSCRIPTION_SLUG = 'monthly-shot-pack';

    public const FRUIT_BASKET_SLUG = 'fruit-basket';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'stock_with_ginger' => 'integer',
            'stock_without_ginger' => 'integer',
            'pack_units' => 'integer',
            'chooses_pack' => 'boolean',
            'is_active' => 'boolean',
            'tags' => 'array',
            'sort_order' => 'integer',
            'highlights' => 'array',
            'ingredients' => 'array',
            'basket_types' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function requiresLactoseChoice(): bool
    {
        return $this->slug === self::CLOUDY_CARROT_SLUG;
    }

    public function requiresGingerChoice(): bool
    {
        return $this->slug === self::TIGERNUT_SLUG;
    }

    public function choosesPack(): bool
    {
        return (bool) $this->chooses_pack || $this->slug === self::MONTHLY_SUBSCRIPTION_SLUG;
    }

    public function choosesBasketType(): bool
    {
        return $this->slug === self::FRUIT_BASKET_SLUG
            || (is_array($this->basket_types) && $this->basket_types !== []);
    }

    public function isFruitBasket(): bool
    {
        return $this->choosesBasketType();
    }

    public function showsViewProductButton(): bool
    {
        return $this->choosesPack() || $this->choosesBasketType();
    }

    public function isMixedPack(): bool
    {
        return $this->choosesPack() || in_array($this->slug, [
            'weekly-shot-pack',
            self::MONTHLY_SUBSCRIPTION_SLUG,
        ], true);
    }

    public function isSelectableShot(): bool
    {
        if (! $this->is_active || $this->isMixedPack() || $this->isFruitBasket() || $this->isComingSoon()) {
            return false;
        }

        return ! $this->isDrink();
    }

    /**
     * @return list<array{slug: string, name: string, price: string, ingredients: list<string>}>
     */
    public function basketTypes(): array
    {
        return app(FruitBaskets::class)->types($this);
    }

    public function startingBasketPrice(): string
    {
        return app(FruitBaskets::class)->startingPrice($this);
    }

    public function stockColumn(?bool $withGinger): string
    {
        if ($this->requiresGingerChoice() && $withGinger !== null) {
            return $withGinger ? 'stock_with_ginger' : 'stock_without_ginger';
        }

        return 'stock_quantity';
    }

    /**
     * @return array{column: string, previous: int, stock: int}
     */
    public function applyStockChange(int $delta, ?bool $withGinger = null): array
    {
        $column = $this->stockColumn($withGinger);
        $previous = (int) $this->getAttribute($column);
        $next = $delta < 0 ? max(0, $previous + $delta) : $previous + $delta;

        $this->update([$column => $next]);

        return [
            'column' => $column,
            'previous' => $previous,
            'stock' => $next,
        ];
    }

    public function isDrink(): bool
    {
        $this->loadMissing('category');

        return $this->category?->isDrinksCategory() ?? false;
    }

    public function hasStoryContent(): bool
    {
        return filled($this->taste)
            || filled($this->ritual)
            || filled($this->bottle_size)
            || $this->highlightList() !== []
            || $this->ingredientList() !== [];
    }

    /**
     * @return list<string>
     */
    public function highlightList(): array
    {
        return collect($this->highlights ?? [])
            ->map(fn (mixed $highlight): string => trim((string) $highlight))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{name: string, image: string|null}>
     */
    public function storefrontIngredients(): array
    {
        return collect($this->ingredientList())
            ->map(fn (array $ingredient): array => [
                'name' => $ingredient['name'],
                'image' => $this->publicAssetUrl($ingredient['image'] ?? null)
                    ?? $this->bundledIngredientImageUrl($ingredient['name']),
            ])
            ->all();
    }

    /**
     * Public image URL for storefront rendering.
     *
     * Prefers an uploaded storage path, then falls back to the formula catalog.
     */
    public function imageUrl(?FormulaCatalog $formulas = null): ?string
    {
        if (filled($this->image_path)) {
            return $this->publicAssetUrl($this->image_path);
        }

        $formulas ??= app(FormulaCatalog::class);

        return $formulas->find($this->slug)['image'] ?? null;
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Products that can show a storefront image (upload or formula catalog).
     *
     * @param  list<string>  $formulaSlugs
     */
    #[Scope]
    protected function withStorefrontImage(Builder $query, array $formulaSlugs = []): Builder
    {
        return $query->where(function (Builder $imageQuery) use ($formulaSlugs): void {
            $imageQuery->whereNotNull('image_path')->where('image_path', '!=', '');

            if ($formulaSlugs !== []) {
                $imageQuery->orWhereIn('slug', $formulaSlugs);
            }
        });
    }

    /**
     * @return list<ProductTag>
     */
    public function tagList(): array
    {
        return collect($this->tags ?? [])
            ->map(fn (mixed $tag): ?ProductTag => $tag instanceof ProductTag ? $tag : ProductTag::tryFrom((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function storefrontTags(): array
    {
        return array_map(fn (ProductTag $tag): array => [
            'value' => $tag->value,
            'label' => $tag->getLabel(),
        ], $this->tagList());
    }

    public function isComingSoon(): bool
    {
        return in_array(ProductTag::ComingSoon, $this->tagList(), true);
    }

    /**
     * @return list<array{name: string, image: string|null}>
     */
    private function ingredientList(): array
    {
        return collect($this->ingredients ?? [])
            ->map(function (mixed $ingredient): ?array {
                if (! is_array($ingredient)) {
                    return null;
                }

                $name = trim((string) ($ingredient['name'] ?? ''));

                if ($name === '') {
                    return null;
                }

                $image = $ingredient['image'] ?? null;

                return [
                    'name' => $name,
                    'image' => filled($image) ? (string) $image : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function publicAssetUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        if (
            str_starts_with($path, '/')
            || str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')
        ) {
            return $path;
        }

        return '/storage/'.$path;
    }

    /**
     * Fall back to bundled public ingredient photos when an admin save clears uploads.
     */
    private function bundledIngredientImageUrl(string $name): ?string
    {
        $aliases = [
            'cayenne pepper' => 'cayenne',
        ];

        $key = Str::lower(trim($name));
        $slug = $aliases[$key] ?? Str::slug($name);
        $path = '/images/ingredients/'.$slug.'.jpg';

        return is_file(public_path($path)) ? $path : null;
    }
}
