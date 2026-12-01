<?php

declare(strict_types=1);

namespace App\Keyboards;

use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;

final class CalculationKeyboard
{
    public const QUICK = '⚡ Быстрый';

    public const DETAILED = '📐 Подробный';

    public const ADD_ROOM = '➕ Добавить комнату';

    public const SAVE = '💾 Сохранить заказ';

    public const CANCEL = '❌ Отменить';

    public const ZERO = '0';

    public static function types(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::QUICK),
            KeyboardButton::make(self::DETAILED)
        )->addRow(
            KeyboardButton::make(self::CANCEL)
        );
    }

    public static function actions(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::ADD_ROOM)
        )->addRow(
            KeyboardButton::make(self::SAVE)
        )->addRow(
            KeyboardButton::make(self::CANCEL)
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

    public static function optional(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::ZERO)
        )->addRow(
            KeyboardButton::make(self::CANCEL)
        );
    }
}