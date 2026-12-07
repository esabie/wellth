<?php

namespace App\Filament\Pages;

use App\Support\PackingReport;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackingList extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Packing list';

    protected static ?string $title = 'Packing list';

    protected static ?string $slug = 'reports/packing-list';

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    protected string $view = 'filament-panels::pages.page';

    public string $startsOn = '';

    public string $endsOn = '';

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $cachedLines = null;

    public function mount(): void
    {
        $validator = validator(request()->query(), [
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        if ($validator->fails()) {
            $this->redirect(Reports::getUrl());

            return;
        }

        $validated = $validator->validated();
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
        if ($this->startsOn === '' || $this->endsOn === '') {
            return null;
        }

        [$from, $until] = PackingReport::between($this->startsOn, $this->endsOn);

        return $from->format('j M Y').' – '.$until->format('j M Y').' · Paid orders still waiting to be packed or delivered.';
    }

    public function download(PackingReport $report): StreamedResponse
    {
        [$from, $until] = PackingReport::between($this->startsOn, $this->endsOn);
        $xlsx = $report->xlsx($report->orders($from, $until), $from, $until);
        $filename = 'wellth-packing-'.$from->toDateString().'-to-'.$until->toDateString().'.xlsx';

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
                ->action(fn (PackingReport $report): StreamedResponse => $this->download($report)),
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
                TextColumn::make('city')->label('City')->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('item')->label('Item')->wrap(),
                TextColumn::make('quantity')->label('Quantity')->alignEnd(),
                TextColumn::make('bottles')->label('Bottles')->alignEnd(),
                TextColumn::make('pack')->label('Pack')->wrap(),
            ])
            ->paginated(false)
            ->emptyStateHeading('Nothing to pack in this range')
            ->emptyStateDescription('No paid orders are still waiting to be packed or delivered between these dates.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Bottles to pack')
                    ->description('How many bottles of each formula to pack.')
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                        'xl' => 3,
                    ])
                    ->schema(fn (): array => $this->bottleSummary()),
                EmbeddedTable::make(),
            ]);
    }

    /**
     * @return list<Text>
     */
    private function bottleSummary(): array
    {
        $totals = app(PackingReport::class)->bottleTotals($this->lines());

        if ($totals === []) {
            return [
                Text::make('No bottles to pack for these dates.'),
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

        if ($this->startsOn === '' || $this->endsOn === '') {
            return $this->cachedLines = [];
        }

        $report = app(PackingReport::class);
        [$from, $until] = PackingReport::between($this->startsOn, $this->endsOn);

        return $this->cachedLines = $report->lines($report->orders($from, $until));
    }
}
