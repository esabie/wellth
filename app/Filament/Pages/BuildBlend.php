<?php

namespace App\Filament\Pages;

use App\Actions\CreateBlendOrder;
use App\Filament\Resources\Orders\OrderResource;
use App\Support\BlendBottle;
use App\Support\BlendIngredients;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use UnitEnum;

class BuildBlend extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Build a blend';

    protected static ?string $title = 'Build a blend';

    protected static ?int $navigationSort = 2;

    protected ?string $subheading = 'Pour 30ml at a time until the 300ml bottle is full, then save it as an order.';

    protected Width|string|null $maxContentWidth = Width::SevenExtraLarge;

    protected string $view = 'filament.pages.build-blend';

    /**
     * @var list<string>
     */
    public array $pours = [];

    public string $customerName = '';

    public string $customerPhone = '';

    public string $shippingLine1 = '';

    public string $shippingCity = '';

    public int $quantity = 1;

    public string $unitPrice = '';

    public function addPour(string $slug): void
    {
        $ingredient = app(BlendIngredients::class)->find($slug);

        if ($ingredient === null) {
            $this->addError('pours', 'That ingredient is not on the list.');

            return;
        }

        if (count($this->pours) >= BlendBottle::maxPours()) {
            return;
        }

        $this->pours[] = $slug;
        $this->resetErrorBag('pours');

        $filled = count($this->pours);

        $this->dispatch(
            'blend-poured',
            slug: $ingredient['slug'],
            color: $ingredient['color'],
            land: (100 - ($filled * 10)).'%',
            full: $filled >= BlendBottle::maxPours(),
        );
    }

    public function undoPour(): void
    {
        array_pop($this->pours);
        $this->resetErrorBag('pours');
    }

    public function clearBottle(): void
    {
        $this->pours = [];
        $this->resetErrorBag('pours');
    }

    public function filledMl(): int
    {
        return count($this->pours) * BlendBottle::POUR_ML;
    }

    public function isFull(): bool
    {
        return count($this->pours) >= BlendBottle::maxPours();
    }

    /**
     * @return list<array{slug: string, name: string, color: string}>
     */
    public function leftIngredients(): array
    {
        $ingredients = app(BlendIngredients::class)->all();

        return array_slice($ingredients, 0, (int) ceil(count($ingredients) / 2));
    }

    /**
     * @return list<array{slug: string, name: string, color: string}>
     */
    public function rightIngredients(): array
    {
        $ingredients = app(BlendIngredients::class)->all();

        return array_slice($ingredients, (int) ceil(count($ingredients) / 2));
    }

    public function pourCount(string $slug): int
    {
        return count(array_filter($this->pours, fn (string $pour): bool => $pour === $slug));
    }

    /**
     * @return list<array{slug: string, name: string, color: string}>
     */
    public function layers(): array
    {
        $ingredients = app(BlendIngredients::class);

        return array_map(function (string $slug) use ($ingredients): array {
            $ingredient = $ingredients->find($slug);

            return $ingredient ?? [
                'slug' => $slug,
                'name' => $slug,
                'color' => '#d9d3c7',
            ];
        }, $this->pours);
    }

    public function recipe(): string
    {
        if ($this->pours === []) {
            return '';
        }

        return app(BlendBottle::class)->describe(
            app(BlendIngredients::class)->storedPours($this->pours),
        );
    }

    public function save(): void
    {
        if (! $this->isFull()) {
            $this->addError('pours', 'Fill the bottle before saving.');

            return;
        }

        $validated = $this->validate([
            'customerName' => ['required', 'string', 'max:120'],
            'customerPhone' => ['required', 'string', 'max:30'],
            'shippingLine1' => ['required', 'string', 'max:255'],
            'shippingCity' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'unitPrice' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
        ], [
            'customerName.required' => 'Enter the customer name.',
            'customerPhone.required' => 'Enter a phone number.',
            'shippingLine1.required' => 'Enter the delivery address.',
            'shippingCity.required' => 'Enter the city.',
            'quantity.min' => 'Add at least one bottle.',
            'unitPrice.required' => 'Enter the price for one bottle.',
            'unitPrice.min' => 'Enter a price above zero.',
        ]);

        try {
            $order = app(CreateBlendOrder::class)->handle($this->pours, [
                'customer_name' => $validated['customerName'],
                'customer_phone' => $validated['customerPhone'],
                'shipping_line1' => $validated['shippingLine1'],
                'shipping_city' => $validated['shippingCity'],
                'quantity' => (int) $validated['quantity'],
                'unit_price' => $validated['unitPrice'],
            ]);
        } catch (InvalidArgumentException $exception) {
            $this->addError('pours', $exception->getMessage());

            return;
        }

        Notification::make()
            ->title('Blend order created')
            ->body($order->uuid.' is pending payment.')
            ->success()
            ->send();

        $this->redirect(OrderResource::getUrl('view', ['record' => $order]));
    }
}
