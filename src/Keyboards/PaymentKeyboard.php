<?php

declare(strict_types=1);

namespace App\Keyboards;

use App\Enums\PaymentType;

use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;

final class PaymentKeyboard
{
    public const CASH = '💵 Наличные';
    public const TRANSFER = '💳 Перевод';
    public const OTHER = '💰 Другой способ';

    public const CONFIRM = '✅ Подтвердить оплату';
    public const CANCEL = '❌ Отменить';

    public static function cancel(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::CANCEL)
        );
    }

    public static function methods(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::CASH),
            KeyboardButton::make(self::TRANSFER)
        )->addRow(
            KeyboardButton::make(self::OTHER)
        )->addRow(
            KeyboardButton::make(self::CANCEL)
        );
    }

    public static function confirm(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true
        )->addRow(
            KeyboardButton::make(self::CONFIRM)
        )->addRow(
            KeyboardButton::make(self::CANCEL)
        );
    }

    public static function parseType(
        string $text
    ): ?PaymentType {

        return match ($text) {
            self::CASH => PaymentType::Cash,

            self::TRANSFER => PaymentType::Transfer,

            self::OTHER => PaymentType::Other,

            default => null
        };
    }
}