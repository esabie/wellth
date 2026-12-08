<?php

use App\Enums\OrderStatus;
use App\Filament\Pages\PackingList;
use App\Filament\Pages\PaidOrders;
use App\Filament\Pages\Reports;
use App\Filament\Widgets\ShopStatsOverview;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\PackingReport;
use App\Support\PaidOrdersReport;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('admins can open the reports page', function () {
    $this->get('/hq/reports')
        ->assertOk()
        ->assertSee('Reports')
        ->assertSee('Packing list')
        ->assertSee('Choose dates')
        ->assertSee('Paid orders')
        ->assertSee('Choose filter')
        ->assertSee('reports-grid')
        ->assertDontSee('Start date');
});

test('guests are sent to the login page from reports', function () {
    auth()->logout();

    $this->get('/hq/reports')
        ->assertRedirect('/hq/login');
});

test('opening the packing list asks for a start date and an end date', function () {
    $component = Livewire::test(Reports::class)
        ->assertDontSee('Start date')
        ->mountAction(TestAction::make('packingList')->schemaComponent('content', ''));

    $schemaName = $component->instance()->getMountedActionSchemaName();

    $labels = collect($component->instance()->{$schemaName}->getComponents())
        ->map(fn ($field): string => (string) $field->getLabel())
        ->all();

    expect($component->instance()->getMountedAction()->getModalHeading())->toBe('Packing list')
        ->and($component->instance()->getMountedAction()->getModalSubmitActionLabel())->toBe('View report')
        ->and($labels)->toBe(['Start date', 'End date']);
});

test('the packing list requires a start date and an end date', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('packingList')->schemaComponent('content', ''), data: [])
        ->assertHasActionErrors(['starts_on', 'ends_on']);
});

test('the packing list rejects an end date before the start date', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('packingList')->schemaComponent('content', ''), data: [
            'starts_on' => '2026-10-14',
            'ends_on' => '2026-10-01',
        ])
        ->assertHasActionErrors(['ends_on']);
});

test('opening paid orders asks for a status filter before the dates', function () {
    $component = Livewire::test(Reports::class)
        ->assertDontSee('Status')
        ->mountAction(TestAction::make('paidOrders')->schemaComponent('content', ''));

    $schemaName = $component->instance()->getMountedActionSchemaName();
    $steps = $component->instance()->{$schemaName}->getComponents()[0]->getChildComponents();

    $filterFields = collect($steps[0]->getChildComponents())
        ->map(fn ($field): string => (string) $field->getLabel())
        ->all();
    $dateFields = collect($steps[1]->getChildComponents())
        ->map(fn ($field): string => (string) $field->getLabel())
        ->all();

    $generate = $component->instance()->{$schemaName}->getComponents()[0]->getSubmitAction();

    expect($steps[0]->getLabel())->toBe('Filter')
        ->and($steps[1]->getLabel())->toBe('Dates')
        ->and($filterFields)->toBe(['Status'])
        ->and($dateFields)->toBe(['Start date', 'End date'])
        ->and($component->instance()->getMountedAction()->getModalSubmitAction())->toBeNull()
        ->and((string) $generate)->toContain('fi-ac-btn-action')
        ->and((string) $generate)->toContain('type="submit"')
        ->and((string) $generate)->toContain('View report');
});

test('paid orders requires a status and both dates', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('paidOrders')->schemaComponent('content', ''), data: [
            'status' => null,
        ])
        ->assertHasActionErrors(['status', 'starts_on', 'ends_on']);
});

test('paid orders rejects an end date before the start date', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('paidOrders')->schemaComponent('content', ''), data: [
            'status' => PaidOrdersReport::ALL,
            'starts_on' => '2026-10-14',
            'ends_on' => '2026-10-01',
        ])
        ->assertHasActionErrors(['ends_on']);
});

test('paid orders rejects a status that is not paid', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('paidOrders')->schemaComponent('content', ''), data: [
            'status' => OrderStatus::Pending->value,
            'starts_on' => '2026-10-12',
            'ends_on' => '2026-10-14',
        ])
        ->assertHasActionErrors(['status']);
});

test('choosing packing list dates opens the report', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('packingList')->schemaComponent('content', ''), data: [
            'starts_on' => '2026-10-12',
            'ends_on' => '2026-10-14',
        ])
        ->assertRedirect(PackingList::getUrl([
            'starts_on' => '2026-10-12',
            'ends_on' => '2026-10-14',
        ]));
});

test('choosing a paid orders filter opens the report', function () {
    Livewire::test(Reports::class)
        ->callAction(TestAction::make('paidOrders')->schemaComponent('content', ''), data: [
            'status' => PaidOrdersReport::ALL,
            'starts_on' => '2026-10-12',
            'ends_on' => '2026-10-14',
        ])
        ->assertRedirect(PaidOrders::getUrl([
            'status' => PaidOrdersReport::ALL,
            'starts_on' => '2026-10-12',
            'ends_on' => '2026-10-14',
        ]));
});

test('a packing list with an invalid date range returns to reports', function () {
    $this->get('/hq/reports/packing-list?starts_on=2026-10-14&ends_on=2026-10-01')
        ->assertRedirect('/hq/reports');
});

test('a paid orders report with an unpaid status returns to reports', function () {
    $this->get('/hq/reports/paid-orders?status=pending&starts_on=2026-10-12&ends_on=2026-10-14')
        ->assertRedirect('/hq/reports');
});

test('guests are sent to the login page from a report', function () {
    auth()->logout();

    $this->get('/hq/reports/packing-list?starts_on=2026-10-12&ends_on=2026-10-14')
        ->assertRedirect('/hq/login');

    $this->get('/hq/reports/paid-orders?status=all&starts_on=2026-10-12&ends_on=2026-10-14')
        ->assertRedirect('/hq/login');
});

test('the paid status filter lists only orders paid in that status and date range', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    Order::factory()->paid()->create([
        'uuid' => 'WLPAID001',
        'customer_name' => 'Ama Mensah',
        'customer_phone' => '0244111222',
        'shipping_city' => 'Accra',
        'total' => '120.00',
        'paid_at' => now(),
    ]);
    Order::factory()->delivered()->create([
        'uuid' => 'WLPAID002',
        'customer_name' => 'Yaw Mensah',
        'total' => '80.00',
        'paid_at' => now(),
    ]);
    Order::factory()->create([
        'status' => OrderStatus::Pending,
        'customer_name' => 'Kojo Asante',
        'paid_at' => now(),
    ]);
    Order::factory()->paid()->create([
        'uuid' => 'WLPAID004',
        'customer_name' => 'Akosua Darko',
        'paid_at' => Carbon::parse('2026-10-01'),
    ]);
    Order::factory()->paid()->create([
        'uuid' => 'WLPAID005',
        'customer_name' => 'Akua Owusu',
        'paid_at' => Carbon::parse('2026-10-20'),
    ]);

    Livewire::withQueryParams([
        'status' => OrderStatus::Paid->value,
        'starts_on' => '2026-10-12',
        'ends_on' => '2026-10-14',
    ])->test(PaidOrders::class)
        ->assertOk()
        ->assertSee('Ama Mensah')
        ->assertSee('1 order')
        ->assertSee('120.00')
        ->assertSee('Download')
        ->assertDontSee('City')
        ->assertDontSee('Accra')
        ->assertDontSee('Yaw Mensah')
        ->assertDontSee('Kojo Asante')
        ->assertDontSee('Akosua Darko')
        ->assertDontSee('Akua Owusu');

    $response = paidOrdersDownload(OrderStatus::Paid->value, '2026-10-12', '2026-10-14');
    $sheet = paidOrdersSheet($response['xlsx']);

    $flat = collect($sheet->rangeToArray('A1:I12', null, true, false, false))
        ->flatten()
        ->filter(fn (mixed $value): bool => filled($value))
        ->values();

    expect($response['filename'])->toContain('wellth-paid-orders-paid-2026-10-12-to-2026-10-14.xlsx')
        ->and($response['type'])->toContain('spreadsheetml.sheet')
        ->and($sheet->getCell('A1')->getValue())->toBe('WELLTH PAID ORDERS')
        ->and($sheet->getCell('A2')->getValue())->toContain('Paid')
        ->and($sheet->getCell('A2')->getValue())->toContain('12 Oct 2026')
        ->and($sheet->getCell('A2')->getValue())->toContain('14 Oct 2026')
        ->and($sheet->getCell('A4')->getValue())->toBe('WLPAID001')
        ->and($sheet->getCell('B4')->getValue())->toBe('Ama Mensah')
        ->and($sheet->getCell('C4')->getValue())->toBe('0244111222')
        ->and($sheet->getCell('D4')->getValue())->toBe('Paid')
        ->and($sheet->getCell('H4')->getValue())->toEqual(120)
        ->and($flat)->not->toContain('Accra')
        ->and($flat)->not->toContain('City')
        ->and($sheet->getCell('A6')->getValue())->toBe('Orders')
        ->and($sheet->getCell('B6')->getValue())->toBe(1)
        ->and($sheet->getCell('B7')->getValue())->toEqual(120)
        ->and($flat)->not->toContain('Yaw Mensah')
        ->and($flat)->not->toContain('Kojo Asante')
        ->and($flat)->not->toContain('Akosua Darko')
        ->and($flat)->not->toContain('Akua Owusu');
});

test('all paid orders includes delivered orders paid in the date range', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    Order::factory()->delivered()->create([
        'uuid' => 'WLPAID010',
        'customer_name' => 'Yaw Mensah',
        'total' => '80.00',
        'paid_at' => Carbon::parse('2026-10-14 10:00:00'),
    ]);
    Order::factory()->preparing()->create([
        'uuid' => 'WLPAID011',
        'customer_name' => 'Efua Boateng',
        'total' => '40.00',
        'paid_at' => Carbon::parse('2026-10-14 12:00:00'),
    ]);
    Order::factory()->create([
        'status' => OrderStatus::Pending,
        'customer_name' => 'Kojo Asante',
        'paid_at' => now(),
    ]);
    Order::factory()->paid()->create([
        'uuid' => 'WLPAID012',
        'customer_name' => 'Akua Owusu',
        'paid_at' => Carbon::parse('2026-10-20'),
    ]);

    Livewire::withQueryParams([
        'status' => PaidOrdersReport::ALL,
        'starts_on' => '2026-10-12',
        'ends_on' => '2026-10-14',
    ])->test(PaidOrders::class)
        ->assertOk()
        ->assertSee('Yaw Mensah')
        ->assertSee('Efua Boateng')
        ->assertSee('2 orders')
        ->assertSee('120.00')
        ->assertDontSee('Kojo Asante')
        ->assertDontSee('Akua Owusu');

    $response = paidOrdersDownload(PaidOrdersReport::ALL, '2026-10-12', '2026-10-14');
    $sheet = paidOrdersSheet($response['xlsx']);
    $flat = collect($sheet->rangeToArray('A1:I12', null, true, false, false))->flatten();

    expect($response['filename'])->toContain('wellth-paid-orders-all-2026-10-12-to-2026-10-14.xlsx')
        ->and($sheet->getCell('A4')->getValue())->toBe('WLPAID010')
        ->and($sheet->getCell('D4')->getValue())->toBe('Delivered')
        ->and($sheet->getCell('A5')->getValue())->toBe('WLPAID011')
        ->and($sheet->getCell('D5')->getValue())->toBe('Preparing')
        ->and($sheet->getCell('B8')->getValue())->toEqual(120)
        ->and($flat)->not->toContain('Kojo Asante')
        ->and($flat)->not->toContain('Akua Owusu');
});

test('paid orders include each item and bottle count', function () {
    $this->travelTo(Carbon::parse('2026-10-14 15:00:00'));

    $paid = Order::factory()->paid()->create([
        'uuid' => 'WLPAID020',
        'customer_name' => 'Ama Mensah',
        'total' => '120.00',
        'paid_at' => now(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $paid->id,
        'product_name' => 'Ginja',
        'product_slug' => 'ginja',
        'quantity' => 4,
    ]);
    OrderItem::factory()->create([
        'order_id' => $paid->id,
        'product_name' => 'Wellth Bouquet',
        'product_slug' => PackingReport::BOUQUET_SLUG,
        'quantity' => 1,
    ]);

    Livewire::withQueryParams([
        'status' => PaidOrdersReport::ALL,
        'starts_on' => '2026-10-12',
        'ends_on' => '2026-10-14',
    ])->test(PaidOrders::class)
        ->assertOk()
        ->assertSee('Ginja')
        ->assertSee('Wellth Bouquet')
        ->assertSee('Bottles')
        ->assertSee('Ginja · 6')
        ->assertSee('1 order')
        ->assertSee('120.00')
        ->assertDontSee('Pack')
        ->assertDontSee('4 × Ginja')
        ->assertDontSee('240.00');

    $response = paidOrdersDownload(PaidOrdersReport::ALL, '2026-10-12', '2026-10-14');
    $sheet = paidOrdersSheet($response['xlsx']);
    $flat = collect($sheet->rangeToArray('A1:I20', null, true, false, false))->flatten();

    expect($sheet->getCell('E3')->getValue())->toBe('Item')
        ->and($sheet->getCell('G3')->getValue())->toBe('Bottles')
        ->and($sheet->getCell('H3')->getValue())->toBe('Total')
        ->and($sheet->getCell('E4')->getValue())->toBe('Ginja')
        ->and($sheet->getCell('F4')->getValue())->toBe(4)
        ->and($sheet->getCell('G4')->getValue())->toBe(4)
        ->and($sheet->getCell('H4')->getValue())->toEqual(120)
        ->and($sheet->getCell('E5')->getValue())->toBe('Wellth Bouquet')
        ->and($sheet->getCell('G5')->getValue())->toBe(12)
        ->and($sheet->getCell('H5')->getValue())->toEqual(120)
        ->and($flat)->not->toContain('Pack')
        ->and($flat)->not->toContain('4 × Ginja')
        ->and($sheet->getCell('A7')->getValue())->toBe('Orders')
        ->and($sheet->getCell('B7')->getValue())->toBe(1)
        ->and($sheet->getCell('B8')->getValue())->toEqual(120)
        ->and($sheet->getCell('A10')->getValue())->toBe('Products')
        ->and($sheet->getCell('B10')->getValue())->toBe('Bottles')
        ->and($sheet->getCell('A14')->getValue())->toBe('Ginja')
        ->and($sheet->getCell('B14')->getValue())->toBe(6);
});

test('the sales overview does not include the packing list', function () {
    Livewire::test(ShopStatsOverview::class)
        ->assertOk()
        ->assertDontSee('Packing list');
});

/**
 * @return array{xlsx: string, filename: string, type: string}
 */
function paidOrdersDownload(string $status, string $startsOn, string $endsOn): array
{
    $component = Livewire::withQueryParams([
        'status' => $status,
        'starts_on' => $startsOn,
        'ends_on' => $endsOn,
    ])->test(PaidOrders::class);

    $component->assertSee('Download');

    $response = $component->instance()->mountAction('download');

    ob_start();
    $response->sendContent();

    return [
        'xlsx' => ob_get_clean(),
        'filename' => (string) $response->headers->get('content-disposition'),
        'type' => (string) $response->headers->get('content-type'),
    ];
}

function paidOrdersSheet(string $xlsx): Worksheet
{
    $temp = tempnam(sys_get_temp_dir(), 'paid-orders-test-');
    file_put_contents($temp, $xlsx);
    $sheet = IOFactory::load($temp)->getActiveSheet();
    unlink($temp);

    return $sheet;
}
