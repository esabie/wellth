<?php

namespace App\Filament\Pages;

use App\Actions\DispatchWrappedLinks;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\ShopPeople;
use App\Support\YearInReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListCustomers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $title = 'Customers';

    protected static ?string $slug = 'users/customers';

    protected ?string $subheading = 'Everyone who has ordered, and those who have successfully paid.';

    public string $customerList = 'customers';

    /** @var Collection<int, string>|null */
    private ?Collection $wrappedAudience = null;

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    protected string $view = 'filament-panels::pages.page';

    public function mount(): void
    {
        $this->mountInteractsWithTable();
    }

    public function getBreadcrumbs(): array
    {
        return [
            Users::getUrl() => 'Users',
            ...(filled($this->getTitle()) ? ['' => $this->getTitle()] : []),
        ];
    }

    public function updatedCustomerList(): void
    {
        $this->resetPage();
        $this->flushCachedTableRecords();
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendWrappedLinks')
                ->label('Send wrapped links')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Send wrapped links')
                ->modalDescription(function (): string {
                    $year = now()->year;
                    $pending = app(DispatchWrappedLinks::class)->pendingCount();

                    if ($pending === 0) {
                        return "Everyone who paid in {$year} already has their wrapped link.";
                    }

                    $people = $pending === 1 ? '1 customer' : "{$pending} customers";

                    return "Texts {$people} who paid in {$year} and have not received their link yet.";
                })
                ->modalSubmitActionLabel('Send texts')
                ->action(function (DispatchWrappedLinks $dispatch): void {
                    $this->reportWrappedDispatch($dispatch->handle());
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ($this->customerList === 'paid'
                ? app(ShopPeople::class)->paidCustomersQuery()
                : app(ShopPeople::class)->customersQuery())->with('wrappedLink'))
            ->columns([
                TextColumn::make('customer_name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('customer_phone')
                    ->label('Phone')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('customer_email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable()
                    ->visibleFrom('lg')
                    ->placeholder('—'),
                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('lifetime_total')
                    ->label('Lifetime total')
                    ->money(config('shop.currency', 'GHS'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('last_ordered_at')
                    ->label('Last order')
                    ->dateTime()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('wrapped_status')
                    ->label('Wrapped')
                    ->badge()
                    ->state(fn (Order $record): string => filled($record->wrappedLink?->invited_at) ? 'Sent' : 'Not sent')
                    ->color(fn (string $state): string => $state === 'Sent' ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('sendWrappedLink')
                    ->label(fn (Order $record): string => filled($record->wrappedLink?->invited_at) ? 'Resend wrapped link' : 'Send wrapped link')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Order $record): bool => $this->wrappedAudience()->contains($record->customer_phone_normalized))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Order $record): string => filled($record->wrappedLink?->invited_at) ? 'Resend wrapped link' : 'Send wrapped link')
                    ->modalDescription(fn (Order $record): string => filled($record->wrappedLink?->invited_at)
                        ? 'This customer was already texted. This sends the same link again.'
                        : 'Texts this customer their private wrapped link.')
                    ->modalSubmitActionLabel(fn (Order $record): string => filled($record->wrappedLink?->invited_at) ? 'Send again' : 'Send text')
                    ->action(function (Order $record, DispatchWrappedLinks $dispatch): void {
                        $this->reportWrappedDispatch($dispatch->handle(
                            onlyPhones: [(string) $record->customer_phone_normalized],
                            resend: filled($record->wrappedLink?->invited_at),
                        ));
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('sendSelectedWrappedLinks')
                        ->label('Send wrapped links')
                        ->icon(Heroicon::OutlinedPaperAirplane)
                        ->requiresConfirmation()
                        ->modalHeading('Send wrapped links')
                        ->modalDescription('Texts the selected customers who paid this year and have not received their link yet.')
                        ->modalSubmitActionLabel('Send texts')
                        ->action(function (Collection $records, DispatchWrappedLinks $dispatch): void {
                            $this->reportWrappedDispatch($dispatch->handle(
                                $records->pluck('customer_phone_normalized')->filter()->values()->all(),
                            ));
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('last_ordered_at', 'desc')
            ->recordUrl(fn ($record): string => OrderResource::getUrl('index', [
                'tableSearch' => $record->customer_phone_normalized,
            ]))
            ->paginated([10, 25, 50])
            ->emptyStateHeading(fn (): string => $this->customerList === 'paid' ? 'No paid customers yet' : 'No customers yet')
            ->emptyStateDescription(fn (): string => $this->customerList === 'paid'
                ? 'Customers appear here after a payment is confirmed.'
                : 'Customers appear here after the first checkout order.')
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag);
    }

    /**
     * @return Collection<int, string>
     */
    private function wrappedAudience(): Collection
    {
        return $this->wrappedAudience ??= app(YearInReview::class)->customerPhones((int) now()->year);
    }

    /**
     * @param  array{sent: int, skipped: int, failed: int, error: string|null}  $result
     */
    private function reportWrappedDispatch(array $result): void
    {
        $parts = [];

        if ($result['sent'] === 1) {
            $parts[] = '1 link sent.';
        } elseif ($result['sent'] > 1) {
            $parts[] = "{$result['sent']} links sent.";
        }

        if ($result['skipped'] === 1) {
            $parts[] = '1 customer was skipped because they were already texted or have no paid order this year.';
        } elseif ($result['skipped'] > 1) {
            $parts[] = "{$result['skipped']} customers were skipped because they were already texted or have no paid order this year.";
        }

        if ($result['failed'] === 1) {
            $parts[] = '1 text failed.';
        } elseif ($result['failed'] > 1) {
            $parts[] = "{$result['failed']} texts failed.";
        }

        if ($result['error'] !== null) {
            $parts[] = $result['error'];
        }

        if ($parts === []) {
            $parts[] = 'No customers needed a wrapped link.';
        }

        $notification = Notification::make()
            ->title(match (true) {
                $result['failed'] > 0 => 'Wrapped links finished with errors',
                $result['sent'] > 0 => 'Wrapped links sent',
                default => 'No wrapped links sent',
            })
            ->body(implode(' ', $parts));

        if ($result['failed'] > 0) {
            $notification->danger();
        } elseif ($result['sent'] > 0) {
            $notification->success();
        } else {
            $notification->warning();
        }

        $notification->send();
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make()
                    ->livewireProperty('customerList')
                    ->contained(false)
                    ->tabPanels(false)
                    ->tabs([
                        'customers' => Tab::make('Customers')
                            ->icon(Heroicon::OutlinedShoppingBag)
                            ->badge(fn (): int => app(ShopPeople::class)->customerCount()),
                        'paid' => Tab::make('Paid customers')
                            ->icon(Heroicon::OutlinedBanknotes)
                            ->badge(fn (): int => app(ShopPeople::class)->paidCustomerCount()),
                    ]),
                EmbeddedTable::make(),
            ]);
    }
}
