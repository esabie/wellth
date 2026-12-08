<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PackingReport
{
    public const BOUQUET_SLUG = 'weekly-shot-pack';

    /**
     * Bottles of each formula inside one Wellth Bouquet.
     *
     * @var array<string, int>
     */
    public const BOUQUET_FORMULAS = [
        'Ginja' => 2,
        'Glow Getter' => 2,
        'Ruby Rush' => 2,
        'Crave Control' => 2,
        'Belly Reset' => 2,
        'ABC' => 2,
    ];

    /**
     * Product slugs that make up one Wellth Bouquet, in display order.
     *
     * @var list<string>
     */
    public const BOUQUET_PRODUCT_SLUGS = [
        'ginja',
        'glow-getter',
        'ruby-rush',
        'crave-control',
        'tropic-cool',
        'abc',
    ];

    /**
     * Bottles of each formula inside one monthly subscription.
     *
     * @var array<string, int>
     */
    public const MONTHLY_FORMULAS = [
        'Ginja' => 5,
        'Glow Getter' => 5,
        'Ruby Rush' => 5,
        'Crave Control' => 5,
        'Belly Reset' => 5,
        'ABC' => 5,
    ];

    /**
     * Formulas packed inside a mixed pack, keyed by product slug.
     *
     * @return array<string, int>|null
     */
    public static function formulasForSlug(?string $slug): ?array
    {
        $formulas = match ($slug) {
            self::BOUQUET_SLUG => self::BOUQUET_FORMULAS,
            Product::MONTHLY_SUBSCRIPTION_SLUG => self::MONTHLY_FORMULAS,
            default => null,
        };

        if ($formulas !== null || $slug === null || $slug === '') {
            return $formulas;
        }

        return Product::query()->where('slug', $slug)->where('chooses_pack', true)->exists()
            ? self::MONTHLY_FORMULAS
            : null;
    }

    private const HEADERS = ['Order', 'Customer', 'Phone', 'City', 'Status', 'Item', 'Quantity', 'Bottles', 'Pack'];

    /** Sage from the Wellth logo mark. */
    private const COLOR_SAGE = '607850';

    private const COLOR_SAGE_SOFT = 'E8EEE4';

    private const COLOR_MIST = 'F7F4EF';

    private const COLOR_INK = '1A1A1A';

    private const COLOR_PUNCH = 'E85D2A';

    private const COLOR_WHITE = 'FFFFFF';

    private const COLOR_GRID = 'C8C2B8';

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function between(Carbon|string $startsOn, Carbon|string $endsOn): array
    {
        return [
            Carbon::parse($startsOn)->startOfDay(),
            Carbon::parse($endsOn)->endOfDay(),
        ];
    }

    /**
     * Paid orders still waiting to be packed or delivered between the chosen dates.
     *
     * @return Builder<Order>
     */
    public function orders(Carbon $from, Carbon $until): Builder
    {
        return Order::query()
            ->whereIn('status', [
                OrderStatus::Paid,
                OrderStatus::Preparing,
                OrderStatus::Shipped,
            ])
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<=', $until);
    }

    /**
     * One row per item, in the same order as the spreadsheet.
     *
     * @param  Builder<Order>  $orders
     * @return list<array{
     *     __key: string,
     *     order: string,
     *     customer: string,
     *     phone: string,
     *     city: ?string,
     *     status: string,
     *     item: string,
     *     quantity: int,
     *     bottles: int,
     *     pack: string,
     *     formulas: array<string, int>
     * }>
     */
    public function lines(Builder $orders): array
    {
        $lines = [];

        $loaded = (clone $orders)->with('items')->orderBy('paid_at')->orderBy('id')->get();

        foreach ($loaded as $order) {
            foreach ($order->items as $item) {
                $lines[] = [
                    '__key' => $order->id.'-'.$item->id,
                    'order' => $order->uuid,
                    'customer' => $order->customer_name,
                    'phone' => (string) $order->customer_phone,
                    'city' => $order->shipping_city,
                    'status' => $order->status->getLabel(),
                    ...$this->itemDetails($item),
                ];
            }
        }

        return $lines;
    }

    /**
     * @return array{item: string, quantity: int, bottles: int, pack: string, formulas: array<string, int>}
     */
    public function itemDetails(OrderItem $item): array
    {
        $formulas = $this->bottles($item);

        return [
            'item' => $this->itemLabel($item),
            'quantity' => $item->quantity,
            'bottles' => array_sum($formulas),
            'pack' => $this->packNote($item),
            'formulas' => $formulas,
        ];
    }

    /**
     * @param  list<array{formulas: array<string, int>}>  $lines
     * @return array<string, int>
     */
    public function bottleTotals(array $lines): array
    {
        /** @var array<string, int> $totals */
        $totals = [];

        foreach ($lines as $line) {
            foreach ($line['formulas'] as $formula => $count) {
                $totals[$formula] = ($totals[$formula] ?? 0) + $count;
            }
        }

        ksort($totals);

        return $totals;
    }

    /**
     * @param  Builder<Order>  $orders
     */
    public function xlsx(Builder $orders, ?Carbon $from = null, ?Carbon $until = null): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Packing list');

        $this->writeTitle($sheet, $from, $until);

        $headerRow = 3;
        $sheet->fromArray(self::HEADERS, null, "A{$headerRow}");
        $this->styleHeaderRow($sheet, $headerRow);

        $lines = $this->lines($orders);
        $totals = $this->bottleTotals($lines);
        $row = $headerRow + 1;

        foreach ($lines as $line) {
            $sheet->setCellValue("A{$row}", $line['order']);
            $sheet->setCellValue("B{$row}", $line['customer']);
            $sheet->setCellValueExplicit("C{$row}", $line['phone'], DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $line['city']);
            $sheet->setCellValue("E{$row}", $line['status']);
            $sheet->setCellValue("F{$row}", $line['item']);
            $sheet->setCellValue("G{$row}", $line['quantity']);
            $sheet->setCellValue("H{$row}", $line['bottles']);
            $sheet->setCellValue("I{$row}", $line['pack']);

            $this->styleDataRow($sheet, $row, $row % 2 === 0);

            $row++;
        }

        $lastDataRow = $row - 1;
        $totalsStart = $row + 1;

        $this->writeTotals($sheet, $totalsStart, $totals);

        $this->finishSheet($sheet, $headerRow, $lastDataRow, $totalsStart, count($totals));

        $writer = new Xlsx($spreadsheet);
        $temp = tempnam(sys_get_temp_dir(), 'wellth-packing-');

        try {
            $writer->save($temp);

            return file_get_contents($temp) ?: '';
        } finally {
            $spreadsheet->disconnectWorksheets();
            @unlink($temp);
        }
    }

    private function writeTitle(Worksheet $sheet, ?Carbon $from, ?Carbon $until): void
    {
        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'WELLTH PACKING LIST');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => self::COLOR_WHITE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_SAGE],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sheet->mergeCells('A2:I2');
        $period = ($from !== null && $until !== null)
            ? $from->timezone(config('app.timezone'))->format('j M Y').' – '.$until->timezone(config('app.timezone'))->format('j M Y').' · '
            : '';

        $sheet->setCellValue('A2', 'Undelivered paid orders · '.$period.'Generated '.now()->timezone(config('app.timezone'))->format('j M Y, g:ia'));
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size' => 10,
                'color' => ['rgb' => self::COLOR_SAGE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_SAGE_SOFT],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);
    }

    private function styleHeaderRow(Worksheet $sheet, int $row): void
    {
        $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => self::COLOR_WHITE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_SAGE],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => $this->gridBorders(),
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    private function styleDataRow(Worksheet $sheet, int $row, bool $zebra): void
    {
        $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
            'font' => [
                'color' => ['rgb' => self::COLOR_INK],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $zebra ? self::COLOR_MIST : self::COLOR_WHITE],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => $this->gridBorders(),
        ]);
        $sheet->getStyle("G{$row}:H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    /**
     * @param  array<string, int>  $totals
     */
    private function writeTotals(Worksheet $sheet, int $startRow, array $totals): void
    {
        $sheet->setCellValue("A{$startRow}", 'Products');
        $sheet->setCellValue("B{$startRow}", 'Bottles to pack');
        $sheet->getStyle("A{$startRow}:B{$startRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => self::COLOR_WHITE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_PUNCH],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => $this->gridBorders(),
        ]);
        $sheet->getStyle("B{$startRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $row = $startRow + 1;

        foreach ($totals as $formula => $count) {
            $sheet->setCellValue("A{$row}", $formula);
            $sheet->setCellValue("B{$row}", $count);
            $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                'font' => [
                    'color' => ['rgb' => self::COLOR_INK],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $row % 2 === 0 ? self::COLOR_MIST : self::COLOR_WHITE],
                ],
                'borders' => $this->gridBorders(),
            ]);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }
    }

    /**
     * @return array{allBorders: array{borderStyle: string, color: array{rgb: string}}}
     */
    private function gridBorders(): array
    {
        return [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => self::COLOR_GRID],
            ],
        ];
    }

    private function finishSheet(Worksheet $sheet, int $headerRow, int $lastDataRow, int $totalsStart, int $totalsCount): void
    {
        foreach ([
            'A' => 14,
            'B' => 18,
            'C' => 14,
            'D' => 12,
            'E' => 12,
            'F' => 18,
            'G' => 10,
            'H' => 10,
            'I' => 48,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A'.($headerRow + 1));

        if ($lastDataRow >= $headerRow + 1) {
            $sheet->setAutoFilter("A{$headerRow}:I{$lastDataRow}");
            $sheet->getStyle('G'.($headerRow + 1).":H{$lastDataRow}")->getNumberFormat()->setFormatCode('0');
        }

        if ($totalsCount > 0) {
            $lastTotalsRow = $totalsStart + $totalsCount;
            $sheet->getStyle('B'.($totalsStart + 1).":B{$lastTotalsRow}")->getNumberFormat()->setFormatCode('0');
        }
    }

    private function itemLabel(OrderItem $item): string
    {
        $label = $item->product_name;
        $option = $item->optionLabel();

        return $option === null ? $label : $label.' ('.$option.')';
    }

    private function packNote(OrderItem $item): string
    {
        $custom = $this->customBottles($item);

        if ($custom !== null) {
            return collect($custom)
                ->map(fn (int $count, string $formula): string => $count.' × '.$formula)
                ->implode(', ');
        }

        $formulas = self::formulasForSlug($item->product_slug);

        if ($formulas === null) {
            return $item->quantity.' × '.$this->itemLabel($item);
        }

        return collect($formulas)
            ->map(fn (int $each, string $formula): string => ($each * $item->quantity).' × '.$formula)
            ->implode(', ');
    }

    /**
     * @return array<string, int>|null
     */
    private function customBottles(OrderItem $item): ?array
    {
        if (! is_array($item->pack_contents) || $item->pack_contents === []) {
            return null;
        }

        $bottles = [];

        foreach ($item->pack_contents as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $each = (int) ($row['quantity'] ?? 0);

            if ($name === '' || $each < 1) {
                continue;
            }

            $bottles[$name] = ($bottles[$name] ?? 0) + ($each * $item->quantity);
        }

        return $bottles === [] ? null : $bottles;
    }

    /**
     * @return array<string, int>
     */
    private function bottles(OrderItem $item): array
    {
        $custom = $this->customBottles($item);

        if ($custom !== null) {
            return $custom;
        }

        $formulas = self::formulasForSlug($item->product_slug);

        if ($formulas === null) {
            return [$item->product_name => $item->quantity];
        }

        $bottles = [];

        foreach ($formulas as $formula => $each) {
            $bottles[$formula] = $each * $item->quantity;
        }

        return $bottles;
    }
}
