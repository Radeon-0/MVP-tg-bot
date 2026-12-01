<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\ExcelService;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;

class ReportCommand
{
    public function __invoke(Nutgram $bot): void
    {
        $excelService = new ExcelService();

        $directory = dirname(__DIR__, 2)
            . '/storage/reports';

        $filename = 'report_' . bin2hex(random_bytes(8))
            . '.xlsx';

        $path = $directory . '/' . $filename;

        try {
            $excelService->createReport($path);

            $bot->sendDocument(
                document: InputFile::make($path),
                caption: 'Ваш Excel-отчёт готов!'
            );

        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}