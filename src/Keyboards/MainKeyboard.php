<?php

declare(strict_types=1);

namespace App\Keyboards;

use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;

final class MainKeyboard
{
    public const NEW_ORDER = '🧮 Новый заказ';
    public const MY_ORDERS = '📋 Мои заказы';
    public const COMPLETED = '✅ Завершённые';
    public const INCOME = '💰 Мой заработок';
    public const REPORT = '📊 Excel-отчёт';
    public const SETTINGS = '⚙️ Настройки';

    public static function make(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(
            resize_keyboard: true,
            one_time_keyboard: false,
            input_field_placeholder: 'Выберите действие'
        )->addRow(
            KeyboardButton::make(self::NEW_ORDER)
        )->addRow(
            KeyboardButton::make(self::MY_ORDERS),
            KeyboardButton::make(self::COMPLETED)
        )->addRow(
            KeyboardButton::make(self::INCOME),
            KeyboardButton::make(self::REPORT)
        )->addRow(
            KeyboardButton::make(self::SETTINGS)
        );
    }
}