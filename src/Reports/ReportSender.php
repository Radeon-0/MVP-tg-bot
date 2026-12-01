<?php

declare(strict_types=1);

namespace App\Reports;

use App\DTO\ReportData;

use App\Keyboards\ReportKeyboard;

use SergiX44\Nutgram\Nutgram;

use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;

use RuntimeException;

final class ReportSender
{
    public function __construct(
        private readonly ExcelReportGenerator $generator
    ) {
    }

    public function send(
        Nutgram $bot,
        ReportData $data
    ): void {

        $path = null;

        try {

            $bot->sendMessage(
                '⏳ Формирую Excel-отчёт...'
            );

            $path = $this->generator->generate(
                $data
            );

            $filename = 'Отчёт_'
                . date('Y-m-d_H-i-s')
                . '.xlsx';

            $caption = "✅ Финансовый отчёт готов\n\n";

            $caption .= 'Период: '
                . $data->statistics->range->label()
                . "\n\n";

            $caption .= 'Получено денег: '
                . $data->statistics->formattedReceived()
                . "\n";

            $caption .= 'Завершено заказов: '
                . count($data->orders)
                . "\n";

            $caption .= 'Платежей: '
                . count($data->payments)
                . "\n";

            $caption .= 'Заказов с задолженностью: '
                . count($data->outstandingOrders);

            $file = fopen($path, 'rb');

            if ($file === false) {

                throw new RuntimeException(
                    'Не удалось открыть Excel-файл'
                );
            }

            try {

                $message = $bot->sendDocument(
                    document: InputFile::make(
                        $file,
                        $filename
                    ),

                    caption: $caption,

                    reply_markup: ReportKeyboard::result()
                );

                if ($message === null) {

                    throw new RuntimeException(
                        'Не удалось отправить Excel-файл'
                    );
                }

            } finally {

                if (is_resource($file)) {
                    fclose($file);
                }
            }

        } finally {

            // Удаляем временный отчёт
            // даже при возникновении исключения.

            if ($path !== null && is_file($path)) {

                if (!unlink($path)) {
                    error_log(
                        'Не удалось удалить временный отчёт'
                    );
                }
            }
        }
    }
}