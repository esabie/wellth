<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PaidOrdersReport
{
    public const ALL = 'all';

    private const HEADERS = ['Order', 'Customer', 'Phone', 'City', 'Status', 'Total', 'Paid'];

    /** Sage from the Wellth logo mark. */
    private const COLOR_SAGE = '607850';

    private const COLOR_SAGE_SOFT = 'E8EEE4';

    private const COLOR_MIST = 'F7F4EF';

    private const COLOR_INK = '1A1A1A';

    private const COLOR_PUNCH = 'E85D2A';

    private const COLOR_WHITE = 'FFFFFF';

    private const COLOR_GRID = 'C8C2B8';

    /**
     * @return array<string, string>
     */
    public static function filters(): array
    {
        return [
            self::ALL => 'All paid orders',
            OrderStatus::Paid->value => OrderStatus::Paid->getLabel(),
            OrderStatus::Preparing->value => OrderStatus::Preparing->getLabel(),
            OrderStatus::Shipped->value => OrderStatus::Shipped->getLabel(),
            OrderStatus::Delivered->value => OrderStatus::Delivered->getLabel(),
        ];
    }

    public static function labelFor(?string $filter): string
    {
        return self::filters()[$filter] ?? 'Paid orders';
    }

    /**
     * Paid statuses included by the chosen filter. An unknown filter includes none.
     *
     * @return list<OrderStatus>
     */
    public static function statusesFor(?string $filter): array
    {
        if ($filter === self::ALL) {
            return [
                OrderStatus::Paid,
                OrderStatus::Preparing,
                OrderStatus::Shipped,
                OrderStatus::Delivered,
            ];
        }

        $status = OrderStatus::tryFrom((string) $filter);

        if ($status === null || ! array_key_exists($status->value, self::filters())) {
            return [];
        }

        return [$status];
    }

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
     * @return Builder<Order>
     */
    public function orders(string $status, Carbon $from, Carbon $until): Builder
    {
        return Order::query()
            ->whereIn('status', self::statusesFor($status))
            ->where('paid_at', '>=', $from)
            ->where('paid_at', '<=', $until);
    }

    /**
     * @param  Builder<Order>  $orders
     * @return list<array{
     *     __key: string,
     *     order: string,
     *     customer: string,
     *     phone: string,
     *     city: ?string,
     *     status: string,
     *     total: float,
     *     paid: ?string
     * }>
     */
    public function lines(Builder $orders): array
    {
        $lines = [];

        $loaded = (clone $orders)->orderBy('paid_at')->orderBy('id')->get();

        foreach ($loaded as $order) {
            $lines[] = [
                '__key' => (string) $order->id,
                'order' => $order->uuid,
                'customer' => $order->customer_name,
                'phone' => (string) $order->customer_phone,
                'city' => $order->shipping_city,
                'status' => $order->status->getLabel(),
                'total' => (float) $order->total,
                'paid' => $order->paid_at?->timezone(config('app.timezone'))->format('j M Y, g:ia'),
            ];
        }

        return $lines;
    }

    /**
     * @param  list<array{total: float}>  $lines
     * @return array{count: int, total: float}
     */
    public function summary(array $lines): array
    {
        return [
            'count' => count($lines),
            'total' => array_sum(array_column($lines, 'total')),
        ];
    }

    /**
     * @param  Builder<Order>  $orders
     */
    public function xlsx(Builder $orders, string $filterLabel, Carbon $from, Carbon $until): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Paid orders');

        $this->writeTitle($sheet, $filterLabel, $from, $until);

        $headerRow = 3;
        $sheet->fromArray(self::HEADERS, null, "A{$headerRow}");
        $this->styleHeaderRow($sheet, $headerRow);

        $lines = $this->lines($orders);
        $summary = $this->summary($lines);
        $row = $headerRow + 1;

        foreach ($lines as $line) {
            $sheet->setCellValue("A{$row}", $line['order']);
            $sheet->setCellValue("B{$row}", $line['customer']);
            $sheet->setCellValueExplicit("C{$row}", $line['phone'], DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $line['city']);
            $sheet->setCellValue("E{$row}", $line['status']);
            $sheet->setCellValue("F{$row}", $line['total']);
            $sheet->setCellValue("G{$row}", $line['paid']);

            $this->styleDataRow($sheet, $row, $row % 2 === 0);
            $row++;
        }

        $lastDataRow = $row - 1;
        $totalsRow = $row + 1;
        $this->writeTotals($sheet, $totalsRow, $summary['count'], $summary['total']);
        $this->finishSheet($sheet, $headerRow, $lastDataRow, $totalsRow);

        $writer = new Xlsx($spreadsheet);
        $temp = tempnam(sys_get_temp_dir(), 'wellth-paid-orders-');

        try {
            $writer->save($temp);

            return file_get_contents($temp) ?: '';
        } finally {
            $spreadsheet->disconnectWorksheets();
            @unlink($temp);
        }
    }

    private function writeTitle(Worksheet $sheet, string $filterLabel, Carbon $from, Carbon $until): void
    {
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', 'WELLTH PAID ORDERS');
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

        $period = $from->timezone(config('app.timezone'))->format('j M Y')
            .' – '
            .$until->timezone(config('app.timezone'))->format('j M Y');

        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', $filterLabel.' · '.$period.' · Generated '.now()->timezone(config('app.timezone'))->format('j M Y, g:ia'));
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
        $sheet->getStyle("A{$row}:G{$row}")->applyFromArray([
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
        $sheet->getStyle("A{$row}:G{$row}")->applyFromArray([
            'font' => [
                'color' => ['rgb' => self::COLOR_INK],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $zebra ? self::COLOR_MIST : self::COLOR_WHITE],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => $this->gridBorders(),
        ]);
        $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private function writeTotals(Worksheet $sheet, int $row, int $count, float $total): void
    {
        $sheet->setCellValue("A{$row}", 'Orders');
        $sheet->setCellValue("B{$row}", $count);
        $sheet->setCellValue('A'.($row + 1), 'Total');
        $sheet->setCellValue('B'.($row + 1), $total);

        foreach ([$row, $row + 1] as $totalsRow) {
            $sheet->getStyle("A{$totalsRow}:B{$totalsRow}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => self::COLOR_WHITE],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => self::COLOR_PUNCH],
                ],
                'borders' => $this->gridBorders(),
            ]);
        }

        $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B'.($row + 1))->getNumberFormat()->setFormatCode('#,##0.00');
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

    private function finishSheet(Worksheet $sheet, int $headerRow, int $lastDataRow, int $totalsRow): void
    {
        foreach ([
            'A' => 16,
            'B' => 20,
            'C' => 16,
            'D' => 14,
            'E' => 14,
            'F' => 12,
            'G' => 22,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A'.($headerRow + 1));

        if ($lastDataRow >= $headerRow + 1) {
            $sheet->setAutoFilter("A{$headerRow}:G{$lastDataRow}");
            $sheet->getStyle('F'.($headerRow + 1).":F{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->getStyle('B'.($totalsRow + 1))->getNumberFormat()->setFormatCode('#,##0.00');
    }
}
