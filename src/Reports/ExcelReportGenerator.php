<?php

declare(strict_types=1);

namespace App\Reports;

use App\DTO\ReportData;

use App\Enums\OrderStatus;
use App\Enums\PaymentType;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

final class ExcelReportGenerator
{
    private const MONEY_FORMAT = '#,##0.00 "₽"';

    private const AREA_FORMAT = '#,##0.00 "м²"';

    private readonly DateTimeZone $timezone;

    public function __construct(
        private readonly string $directory,
        string $timezone = 'UTC'
    ) {

        $this->timezone = new DateTimeZone($timezone);
    }

    public function generate(ReportData $data): string
    {
        if (
            !is_dir($this->directory)
            || !is_writable($this->directory)
        ) {

            throw new RuntimeException(
                'Директория отчётов недоступна'
            );
        }

        $filename = 'report_'
            . date('Y-m-d_H-i-s')
            . '_'
            . bin2hex(random_bytes(8))
            . '.xlsx';

        $path = rtrim($this->directory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . $filename;

        $spreadsheet = new Spreadsheet();

        try {

            $spreadsheet->getProperties()
                ->setCreator('Калькулятор обоев')
                ->setTitle('Финансовый отчёт')
                ->setDescription(
                    $data->statistics->range->label()
                );

            // Лист 1.

            $summarySheet = $spreadsheet->getActiveSheet();

            $summarySheet->setTitle('Сводка');

            $this->buildSummary(
                $summarySheet,
                $data
            );

            // Лист 2.

            $ordersSheet = $spreadsheet->createSheet();

            $ordersSheet->setTitle('Заказы');

            $this->buildOrders(
                $ordersSheet,
                $data
            );

            // Лист 3.

            $paymentsSheet = $spreadsheet->createSheet();

            $paymentsSheet->setTitle('Платежи');

            $this->buildPayments(
                $paymentsSheet,
                $data
            );

            // Лист 4.

            $outstandingSheet = $spreadsheet->createSheet();

            $outstandingSheet->setTitle('Задолженность');

            $this->buildOutstanding(
                $outstandingSheet,
                $data
            );

            $spreadsheet->setActiveSheetIndex(0);

            $writer = new Xlsx($spreadsheet);

            $writer->save($path);

            chmod($path, 0640);

            return $path;

        } catch (Throwable $exception) {

            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;

        } finally {

            $spreadsheet->disconnectWorksheets();

            unset($spreadsheet);
        }
    }

    private function buildSummary(
        Worksheet $sheet,
        ReportData $data
    ): void {

        $s = $data->statistics;

        $this->writeText(
            $sheet,
            'A1',
            'Финансовый отчёт'
        );

        $sheet->mergeCells('A1:B1');

        $sheet->getStyle('A1:B1')
            ->getFont()
            ->setBold(true)
            ->setSize(20);

        $this->writeText($sheet, 'A2', 'Период');

        $this->writeText(
            $sheet,
            'B2',
            $s->range->label()
        );

        $this->writeText(
            $sheet,
            'A3',
            'Часовой пояс'
        );

        $this->writeText(
            $sheet,
            'B3',
            $this->timezone->getName()
        );

        $this->header(
            $sheet,
            ['Показатель', 'Значение'],
            5
        );

        $rows = [
            ['Получено денег', $s->receivedAmount],
            ['Наличными', $s->cashAmount],
            ['Переводами', $s->transferAmount],
            ['Другие способы', $s->otherAmount],
            ['Количество платежей', $s->paymentCount],
            ['Завершено заказов', $s->completedOrderCount],
            ['Площадь работ', $s->completedArea],
            ['Стоимость выполненных работ', $s->completedAmount],
            ['Текущая задолженность', $s->outstandingAmount]
        ];

        $row = 6;

        foreach ($rows as [$label, $value]) {

            $this->writeText(
                $sheet,
                'A' . $row,
                $label
            );

            $this->writeNumber(
                $sheet,
                'B' . $row,
                $value
            );

            $row++;
        }

        $this->money($sheet, 'B6:B9');

        $this->money($sheet, 'B13:B14');

        $sheet->getStyle('B12')
            ->getNumberFormat()
            ->setFormatCode(self::AREA_FORMAT);

        $sheet->getStyle('A6:B6')
            ->getFont()
            ->setBold(true)
            ->setSize(14);

        $sheet->getStyle('A14:B14')
            ->getFont()
            ->setBold(true);

        $this->writeText(
            $sheet,
            'A16',
            'Задолженность по всем неотменённым заказам'
        );

        $sheet->mergeCells('A16:B16');

        $sheet->getColumnDimension('A')->setWidth(48);

        $sheet->getColumnDimension('B')->setWidth(36);

        $sheet->freezePane('A6');
    }

    private function buildOrders(
        Worksheet $sheet,
        ReportData $data
    ): void {

        $this->header(
            $sheet,
            [
                'ID заказа',
                'Объект',
                'Площадь',
                'Стоимость',
                'Дата создания',
                'Дата завершения'
            ]
        );

        $row = 2;

        foreach ($data->orders as $order) {

            $this->writeText(
                $sheet, "A{$row}", $order['id']
            );

            $this->writeText(
                $sheet, "B{$row}", $order['object_name']
            );

            $this->writeNumber(
                $sheet, "C{$row}", $order['total_area']
            );

            $this->writeNumber(
                $sheet, "D{$row}", $order['total_price']
            );

            $this->writeText(
                $sheet,
                "E{$row}",
                $this->formatDate($order['created_at'])
            );

            $this->writeText(
                $sheet,
                "F{$row}",
                $this->formatDate($order['completed_at'])
            );

            $row++;
        }

        if ($row > 2) {

            $last = $row - 1;

            $sheet->getStyle("C2:C{$last}")
                ->getNumberFormat()
                ->setFormatCode(self::AREA_FORMAT);

            $this->money($sheet, "D2:D{$last}");
        }

        $this->writeText($sheet, "B{$row}", 'Итого');

        if ($row > 2) {

            $last = $row - 1;

            $sheet->setCellValue(
                "C{$row}",
                "=SUM(C2:C{$last})"
            );

            $sheet->setCellValue(
                "D{$row}",
                "=SUM(D2:D{$last})"
            );

        } else {

            $sheet->setCellValue("C{$row}", 0);

            $sheet->setCellValue("D{$row}", 0);
        }

        $sheet->getStyle("C{$row}")
            ->getNumberFormat()
            ->setFormatCode(self::AREA_FORMAT);

        $this->money($sheet, "D{$row}");

        $this->finishTable(
            $sheet,
            'F',
            $row,
            [14, 35, 18, 22, 23, 23]
        );
    }

    private function buildPayments(
        Worksheet $sheet,
        ReportData $data
    ): void {

        $this->header(
            $sheet,
            [
                'ID платежа',
                'ID заказа',
                'Объект',
                'Сумма',
                'Способ оплаты',
                'Дата оплаты',
                'Комментарий'
            ]
        );

        $row = 2;

        foreach ($data->payments as $payment) {

            $type = PaymentType::from(
                $payment['payment_type']
            );

            $this->writeText(
                $sheet, "A{$row}", $payment['id']
            );

            $this->writeText(
                $sheet, "B{$row}", $payment['order_id']
            );

            $this->writeText(
                $sheet, "C{$row}", $payment['object_name']
            );

            $this->writeNumber(
                $sheet, "D{$row}", $payment['amount']
            );

            $this->writeText(
                $sheet, "E{$row}", $type->label()
            );

            $this->writeText(
                $sheet,
                "F{$row}",
                $this->formatDate($payment['paid_at'])
            );

            $this->writeText(
                $sheet, "G{$row}", $payment['notes']
            );

            $row++;
        }

        $this->writeText($sheet, "C{$row}", 'Итого');

        if ($row > 2) {

            $last = $row - 1;

            $sheet->setCellValue(
                "D{$row}",
                "=SUM(D2:D{$last})"
            );

        } else {

            $sheet->setCellValue("D{$row}", 0);
        }

        $this->money($sheet, "D2:D{$row}");

        $this->finishTable(
            $sheet,
            'G',
            $row,
            [15, 15, 35, 22, 23, 23, 40]
        );
    }

    private function buildOutstanding(
        Worksheet $sheet,
        ReportData $data
    ): void {

        $this->header(
            $sheet,
            [
                'ID заказа',
                'Объект',
                'Статус',
                'Стоимость',
                'Получено',
                'Остаток'
            ]
        );

        $row = 2;

        foreach ($data->outstandingOrders as $order) {

            $status = OrderStatus::from(
                $order['status']
            );

            $this->writeText(
                $sheet, "A{$row}", $order['id']
            );

            $this->writeText(
                $sheet, "B{$row}", $order['object_name']
            );

            $this->writeText(
                $sheet, "C{$row}", $status->label()
            );

            $this->writeNumber(
                $sheet, "D{$row}", $order['total_price']
            );

            $this->writeNumber(
                $sheet, "E{$row}", $order['paid_amount']
            );

            $this->writeNumber(
                $sheet, "F{$row}", $order['remaining_amount']
            );

            $row++;
        }

        $this->writeText($sheet, "C{$row}", 'Итого');

        foreach (['D', 'E', 'F'] as $column) {

            if ($row > 2) {

                $last = $row - 1;

                $sheet->setCellValue(
                    "{$column}{$row}",
                    "=SUM({$column}2:{$column}{$last})"
                );

            } else {

                $sheet->setCellValue(
                    "{$column}{$row}",
                    0
                );
            }
        }

        $this->money($sheet, "D2:F{$row}");

        $this->finishTable(
            $sheet,
            'F',
            $row,
            [14, 35, 22, 22, 22, 22]
        );
    }

    private function header(
        Worksheet $sheet,
        array $headers,
        int $row = 1
    ): void {

        foreach ($headers as $index => $header) {

            $column = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $this->writeText(
                $sheet,
                $column . $row,
                $header
            );
        }

        $lastColumn = Coordinate::stringFromColumnIndex(
            count($headers)
        );

        $sheet->getStyle(
            "A{$row}:{$lastColumn}{$row}"
        )->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => [
                    'rgb' => 'FFFFFF'
                ]
            ],

            'fill' => [
                'fillType' => Fill::FILL_SOLID,

                'startColor' => [
                    'rgb' => '217346'
                ]
            ],

            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]);

        $sheet->getRowDimension($row)
            ->setRowHeight(26);
    }

    private function finishTable(
        Worksheet $sheet,
        string $lastColumn,
        int $totalRow,
        array $widths
    ): void {

        foreach ($widths as $index => $width) {

            $column = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $sheet->getColumnDimension($column)
                ->setWidth($width);
        }

        $lastDataRow = max(1, $totalRow - 1);

        $sheet->setAutoFilter(
            "A1:{$lastColumn}{$lastDataRow}"
        );

        $sheet->freezePane('A2');

        $sheet->getStyle(
            "A{$totalRow}:{$lastColumn}{$totalRow}"
        )->applyFromArray([

            'font' => [
                'bold' => true
            ],

            'fill' => [
                'fillType' => Fill::FILL_SOLID,

                'startColor' => [
                    'rgb' => 'E2EFDA'
                ]
            ]
        ]);
    }

    private function money(
        Worksheet $sheet,
        string $range
    ): void {

        $sheet->getStyle($range)
            ->getNumberFormat()
            ->setFormatCode(self::MONEY_FORMAT);
    }

    private function writeText(
        Worksheet $sheet,
        string $cell,
        string|int|null $value
    ): void {

        $sheet->setCellValueExplicit(
            $cell,
            (string) ($value ?? ''),
            DataType::TYPE_STRING
        );
    }

    private function writeNumber(
        Worksheet $sheet,
        string $cell,
        string|int $value
    ): void {

        // Excel поддерживает примерно 15
        // значащих десятичных цифр.

        $digits = ltrim(
            str_replace('.', '', (string) $value),
            '0'
        );

        if (strlen($digits) > 15) {

            throw new RuntimeException(
                'Сумма превышает точность Excel'
            );
        }

        $sheet->setCellValueExplicit(
            $cell,
            $value,
            DataType::TYPE_NUMERIC
        );
    }

    private function formatDate(
        ?string $date
    ): string {

        if ($date === null) {
            return '';
        }

        return (new DateTimeImmutable(
            $date,
            new DateTimeZone('UTC')
        ))
            ->setTimezone($this->timezone)
            ->format('d.m.Y H:i:s');
    }
}