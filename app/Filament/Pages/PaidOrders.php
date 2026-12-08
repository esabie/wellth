<?php

namespace App\Filament\Pages;

use App\Support\PackingReport;
use App\Support\PaidOrdersReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaidOrders extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Paid orders';

    protected static ?string $title = 'Paid orders';

    protected static ?string $slug = 'reports/paid-orders';

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    protected string $view = 'filament-panels::pages.page';

    public string $status = '';

    public string $startsOn = '';

    public string $endsOn = '';

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $cachedLines = null;

    public function mount(): void
    {
        $validator = validator(request()->query(), [
            'status' => ['required', 'string', Rule::in(array_keys(PaidOrdersReport::filters()))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        if ($validator->fails()) {
            $this->redirect(Reports::getUrl());

            return;
        }

        $validated = $validator->validated();
        $this->status = (string) $validated['status'];
        $this->startsOn = (string) $validated['starts_on'];
        $this->endsOn = (string) $validated['ends_on'];

        $this->mountInteractsWithTable();
    }

    public function getBreadcrumbs(): array
    {
        return [
            Reports::getUrl() => 'Reports',
            ...(filled($this->getTitle()) ? ['' => $this->getTitle()] : []),
        ];
    }

    public function getSubheading(): string|Htmlable|null
    {
        if ($this->status === '' || $this->startsOn === '' || $this->endsOn === '') {
            return null;
        }

        [$from, $until] = PaidOrdersReport::between($this->startsOn, $this->endsOn);

        return PaidOrdersReport::labelFor($this->status).' · '.$from->format('j M Y').' – '.$until->format('j M Y');
    }

    public function download(PaidOrdersReport $report): StreamedResponse
    {
        [$from, $until] = PaidOrdersReport::between($this->startsOn, $this->endsOn);
        $xlsx = $report->xlsx(
            $report->orders($this->status, $from, $until),
            PaidOrdersReport::labelFor($this->status),
            $from,
            $until,
        );
        $filename = 'wellth-paid-orders-'.$this->status.'-'.$from->toDateString().'-to-'.$until->toDateString().'.xlsx';

        return response()->streamDownload(function () use ($xlsx): void {
            echo $xlsx;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(fn (PaidOrdersReport $report): StreamedResponse => $this->download($report)),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->lines())
            ->heading('Items')
            ->columns([
                TextColumn::make('order')->label('Order'),
                TextColumn::make('customer')->label('Customer'),
                TextColumn::make('phone')->label('Phone')->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('item')->label('Item')->wrap()->placeholder('—'),
                TextColumn::make('quantity')->label('Quantity')->alignEnd()->placeholder('—'),
                TextColumn::make('bottles')->label('Bottles')->alignEnd()->placeholder('—'),
                TextColumn::make('pack')->label('Pack')->wrap()->placeholder('—'),
                TextColumn::make('total')
                    ->label('Total')
                    ->money(config('shop.currency', 'GHS'))
                    ->alignEnd(),
                TextColumn::make('paid')->label('Paid'),
            ])
            ->paginated(false)
            ->emptyStateHeading('No paid orders in this range')
            ->emptyStateDescription('No orders match this status and were paid between these dates.')
            ->emptyStateIcon(Heroicon::OutlinedBanknotes);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Summary')
                    ->schema(fn (): array => [
                        Text::make($this->summaryText()),
                    ]),
                Section::make('Bottles')
                    ->description('How many bottles of each formula were ordered.')
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                        'xl' => 3,
                    ])
                    ->schema(fn (): array => $this->bottleSummary()),
                EmbeddedTable::make(),
            ]);
    }

    private function summaryText(): string
    {
        $summary = app(PaidOrdersReport::class)->summary($this->lines());
        $orders = $summary['count'] === 1 ? '1 order' : $summary['count'].' orders';

        return $orders.' · '.config('shop.currency', 'GHS').' '.number_format($summary['total'], 2);
    }

    /**
     * @return list<Text>
     */
    private function bottleSummary(): array
    {
        $totals = app(PackingReport::class)->bottleTotals($this->lines());

        if ($totals === []) {
            return [
                Text::make('No bottles in this range.'),
            ];
        }

        return collect($totals)
            ->map(fn (int $count, string $formula): Text => Text::make($formula.' · '.$count))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lines(): array
    {
        if ($this->cachedLines !== null) {
            return $this->cachedLines;
        }

        if ($this->status === '' || $this->startsOn === '' || $this->endsOn === '') {
            return $this->cachedLines = [];
        }

        $report = app(PaidOrdersReport::class);
        [$from, $until] = PaidOrdersReport::between($this->startsOn, $this->endsOn);

        return $this->cachedLines = $report->lines($report->orders($this->status, $from, $until));
    }
}
