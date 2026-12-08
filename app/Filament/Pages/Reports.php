<?php

namespace App\Filament\Pages;

use App\Support\PaidOrdersReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $title = 'Reports';

    protected static ?int $navigationSort = 80;

    protected ?string $subheading = 'Packing lists and paid orders for the shop.';

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    protected string $view = 'filament-panels::pages.page';

    /**
     * @return string|array<string>
     */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [
            static::getRouteName(),
            PackingList::getRouteName(),
            PaidOrders::getRouteName(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->columns([
                        'default' => 1,
                        'lg' => 2,
                    ])
                    ->extraAttributes(['class' => 'reports-grid'])
                    ->schema([
                        $this->packingListSection(),
                        $this->paidOrdersSection(),
                    ]),
            ]);
    }

    private function packingListSection(): Section
    {
        return Section::make('Packing list')
            ->description('Paid orders still waiting to be packed or delivered, with each formula counted in bottles.')
            ->icon(Heroicon::OutlinedClipboardDocumentList)
            ->iconColor('primary')
            ->schema([
                Text::make('Choose a start date and an end date. The report opens here, and you can download it from that page.'),
            ])
            ->footerActions([
                Action::make('packingList')
                    ->label('Choose dates')
                    ->color('primary')
                    ->link()
                    ->modalHeading('Packing list')
                    ->modalDescription('Paid orders in this range that are not delivered yet.')
                    ->modalSubmitActionLabel('View report')
                    ->schema([
                        DatePicker::make('starts_on')
                            ->label('Start date')
                            ->required()
                            ->native(false)
                            ->live()
                            ->maxDate(fn (Get $get): mixed => $get('ends_on')),
                        DatePicker::make('ends_on')
                            ->label('End date')
                            ->required()
                            ->native(false)
                            ->minDate(fn (Get $get): mixed => $get('starts_on')),
                    ])
                    ->action(function (array $data): void {
                        $this->redirect(PackingList::getUrl([
                            'starts_on' => Carbon::parse($data['starts_on'])->toDateString(),
                            'ends_on' => Carbon::parse($data['ends_on'])->toDateString(),
                        ]));
                    }),
            ]);
    }

    private function paidOrdersSection(): Section
    {
        return Section::make('Paid orders')
            ->description('Orders that have been paid, with each item, bottle count, and pack, including ones already delivered.')
            ->icon(Heroicon::OutlinedBanknotes)
            ->iconColor('primary')
            ->schema([
                Text::make('Choose a status, then the dates those orders were paid. The report opens here, and you can download it from that page.'),
            ])
            ->footerActions([
                Action::make('paidOrders')
                    ->label('Choose filter')
                    ->color('primary')
                    ->link()
                    ->modalHeading('Paid orders')
                    ->modalDescription('Filter the orders, then choose when they were paid.')
                    ->modalSubmitAction(false)
                    ->modalWidth(Width::Large)
                    ->schema([
                        Wizard::make([
                            Step::make('Filter')
                                ->description('Choose which paid orders to include.')
                                ->schema([
                                    Select::make('status')
                                        ->label('Status')
                                        ->options(PaidOrdersReport::filters())
                                        ->default(PaidOrdersReport::ALL)
                                        ->required(),
                                ]),
                            Step::make('Dates')
                                ->description('Include orders paid on these dates.')
                                ->schema([
                                    DatePicker::make('starts_on')
                                        ->label('Start date')
                                        ->required()
                                        ->native(false)
                                        ->live()
                                        ->maxDate(fn (Get $get): mixed => $get('ends_on')),
                                    DatePicker::make('ends_on')
                                        ->label('End date')
                                        ->required()
                                        ->native(false)
                                        ->minDate(fn (Get $get): mixed => $get('starts_on')),
                                ]),
                        ])
                            ->nextAction(fn (Action $action): Action => $action->label('Continue'))
                            ->submitAction(new HtmlString(
                                Action::make('generatePaidOrders')
                                    ->label('View report')
                                    ->color('primary')
                                    ->button()
                                    ->submit('callMountedAction')
                                    ->livewireClickHandlerEnabled(false)
                                    ->toHtml(),
                            )),
                    ])
                    ->action(function (array $data): void {
                        $this->redirect(PaidOrders::getUrl([
                            'status' => (string) $data['status'],
                            'starts_on' => Carbon::parse($data['starts_on'])->toDateString(),
                            'ends_on' => Carbon::parse($data['ends_on'])->toDateString(),
                        ]));
                    }),
            ]);
    }
}
