<?php

declare(strict_types=1);

namespace App\Keyboards;

use App\Enums\ReportPeriod;

use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;

use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;

final class StatisticsKeyboard
{
    public const CANCEL = '❌ Отменить';

    public static function periods(): InlineKeyboardMarkup
    {
        return InlineKeyboardMarkup::make()

            ->addRow(
                self::periodButton(ReportPeriod::Today),
                self::periodButton(ReportPeriod::Yesterday)
            )

            ->addRow(
                self::periodButton(ReportPeriod::Week),
                self::periodButton(ReportPeriod::Month)
            )

            ->addRow(
                self::periodButton(
                    ReportPeriod::PreviousMonth
                ),

                self::periodButton(
                    ReportPeriod::AllTime
                )
            )

            ->addRow(
                InlineKeyboardButton::make(
                    '📅 Выбрать период',
                    callback_data: 'statistics:custom'
                )
            );
    }

    private static function periodButton(
        ReportPeriod $period
    ): InlineKeyboardButton {

        return InlineKeyboardButton::make(
            $period->label(),

            callback_data:
            'statistics:period:' . $period->value
        );
    }

    public static function result(): InlineKeyboardMarkup
    {
        return InlineKeyboardMarkup::make()

            ->addRow(
                InlineKeyboardButton::make(
                    '⬅️ Выбрать другой период',

                    callback_data: 'statistics:menu'
                )
            );
    }

    public static function cancel(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::CANCEL)
        );
    }
}