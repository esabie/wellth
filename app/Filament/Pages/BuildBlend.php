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

    protected ?string $subheading = 'Pour 30ml at a time until the 300ml bottle is full. Add another blend, or continue to the customer.';

    protected Width|string|null $maxContentWidth = Width::SevenExtraLarge;

    protected string $view = 'filament.pages.build-blend';

    /**
     * @var list<string>
     */
    public array $pours = [];

    /**
     * @var list<array{pours: list<string>, quantity: int, unitPrice: string}>
     */
    public array $blends = [];

    public bool $showingCustomer = false;

    public string $customerName = '';

    public string $customerPhone = '';

    public string $shippingLine1 = '';

    public string $shippingCity = '';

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
        return $this->blendRecipe($this->pours);
    }

    /**
     * @param  list<string>  $pours
     */
    public function blendRecipe(array $pours): string
    {
        if ($pours === []) {
            return '';
        }

        return app(BlendBottle::class)->describe(
            app(BlendIngredients::class)->storedPours($pours),
        );
    }

    public function canContinue(): bool
    {
        if ($this->pours !== [] && ! $this->isFull()) {
            return false;
        }

        return $this->isFull() || $this->blends !== [];
    }

    public function addAnotherBlend(): void
    {
        if (! $this->isFull()) {
            $this->addError('pours', 'Fill the bottle before adding another blend.');

            return;
        }

        $this->stashCurrentBottle();
    }

    public function continueOrder(): void
    {
        if ($this->pours !== [] && ! $this->isFull()) {
            $this->addError('pours', 'Finish this bottle or clear it before continuing.');

            return;
        }

        if ($this->isFull()) {
            $this->stashCurrentBottle();
        }

        if ($this->blends === []) {
            $this->addError('pours', 'Fill the bottle before continuing.');

            return;
        }

        $this->showingCustomer = true;
    }

    public function backToBlends(): void
    {
        $this->showingCustomer = false;
    }

    public function removeBlend(int $index): void
    {
        if (! array_key_exists($index, $this->blends)) {
            return;
        }

        unset($this->blends[$index]);
        $this->blends = array_values($this->blends);
    }

    public function save(): void
    {
        if (! $this->showingCustomer || $this->blends === []) {
            $this->addError('pours', 'Continue to the customer before saving.');

            return;
        }

        $validated = $this->validate([
            'customerName' => ['required', 'string', 'max:120'],
            'customerPhone' => ['required', 'string', 'max:30'],
            'shippingLine1' => ['required', 'string', 'max:255'],
            'shippingCity' => ['required', 'string', 'max:120'],
            'blends' => ['required', 'array', 'min:1'],
            'blends.*.pours' => ['required', 'array', 'size:'.BlendBottle::maxPours()],
            'blends.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'blends.*.unitPrice' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
        ], [
            'customerName.required' => 'Enter the customer name.',
            'customerPhone.required' => 'Enter a phone number.',
            'shippingLine1.required' => 'Enter the delivery address.',
            'shippingCity.required' => 'Enter the city.',
            'blends.*.quantity.min' => 'Add at least one bottle.',
            'blends.*.unitPrice.required' => 'Enter the price for one bottle.',
            'blends.*.unitPrice.min' => 'Enter a price above zero.',
        ]);

        try {
            $order = app(CreateBlendOrder::class)->handle(
                array_map(fn (array $blend): array => [
                    'pours' => $blend['pours'],
                    'quantity' => (int) $blend['quantity'],
                    'unit_price' => $blend['unitPrice'],
                ], $validated['blends']),
                [
                    'customer_name' => $validated['customerName'],
                    'customer_phone' => $validated['customerPhone'],
                    'shipping_line1' => $validated['shippingLine1'],
                    'shipping_city' => $validated['shippingCity'],
                ],
            );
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

    private function stashCurrentBottle(): void
    {
        $this->blends[] = [
            'pours' => $this->pours,
            'quantity' => 1,
            'unitPrice' => '',
        ];
        $this->pours = [];
        $this->resetErrorBag('pours');
        $this->dispatch('blend-reset');
    }
}
