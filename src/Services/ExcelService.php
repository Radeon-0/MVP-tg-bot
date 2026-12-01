<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelService
{
    public function createReport(string $path): void
    {
        $spreadsheet = new Spreadsheet();

        try {
            $sheet = $spreadsheet->getActiveSheet();

            $sheet->setTitle('Отчёт');

            $sheet->fromArray([
                ['ID', 'Товар', 'Количество', 'Сумма'],
                [1, 'Монитор', 2, 30000],
                [2, 'Клавиатура', 5, 12500],
                [3, 'Мышь', 10, 15000],
                [4, 'Видео карта', 1, 50000],
            ]);

            $sheet->setCellValue('B5', 'Итого');
            $sheet->setCellValue('C5', '=SUM(C2:C4)');
            $sheet->setCellValue('D5', '=SUM(D2:D4)');

            $sheet->getStyle('A1:D1')
                ->getFont()
                ->setBold(true);

            foreach (['A', 'B', 'C', 'D'] as $column) {
                $sheet->getColumnDimension($column)
                    ->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);

            $writer->save($path);

        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}