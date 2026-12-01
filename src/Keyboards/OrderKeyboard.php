<?php

declare(strict_types=1);

namespace App\Keyboards;

use App\Models\Order;
use App\Enums\OrderStatus;
use App\DTO\PaymentSummary;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;

final class OrderKeyboard
{
    public static function orders(
        array $orders,
        int $page,
        int $totalPages,
        string $filter = 'all'
    ): InlineKeyboardMarkup {

        $keyboard = InlineKeyboardMarkup::make();

        foreach ($orders as $order) {

            $icon = $order->status->icon();

            $name = mb_strimwidth(
                $order->objectName,
                0,
                24,
                '…'
            );

            $price = number_format(
                (float) $order->totalPrice,
                2,
                ',',
                ' '
            );

            $keyboard->addRow(
                InlineKeyboardButton::make(
                    "{$icon} №{$order->id} {$name} — {$price} ₽",

                    callback_data:
                    "order:view:{$order->id}:{$filter}:{$page}"
                )
            );
        }

        $navigation = [];

        if ($page > 1) {

            $previous = $page - 1;

            $navigation[] = InlineKeyboardButton::make(
                '⬅️ Назад',

                callback_data:
                "order:list:{$filter}:{$previous}"
            );
        }

        $navigation[] = InlineKeyboardButton::make(
            "{$page} / {$totalPages}",
            callback_data: 'order:noop'
        );

        if ($page < $totalPages) {

            $next = $page + 1;

            $navigation[] = InlineKeyboardButton::make(
                'Далее ➡️',

                callback_data:
                "order:list:{$filter}:{$next}"
            );
        }

        $keyboard->addRow(...$navigation);

        $keyboard->addRow(

            InlineKeyboardButton::make(
                'Все',
                callback_data: 'order:list:all:1'
            ),

            InlineKeyboardButton::make(
                'В работе',
                callback_data: 'order:list:in_progress:1'
            )
        );

        $keyboard->addRow(

            InlineKeyboardButton::make(
                'Новые',
                callback_data: 'order:list:pending:1'
            ),

            InlineKeyboardButton::make(
                'Завершённые',
                callback_data: 'order:list:completed:1'
            )
        );

        $keyboard->addRow(
            InlineKeyboardButton::make(
                'Отменённые',
                callback_data: 'order:list:cancelled:1'
            )
        );

        return $keyboard;
    }

    public static function details(
        Order $order,
        string $filter = 'all',
        int $page = 1,
        ?PaymentSummary $summary = null
    ): InlineKeyboardMarkup {

        $keyboard = InlineKeyboardMarkup::make();

        $id = $order->id;

        if (
            $order->status->canChangeTo(
                OrderStatus::InProgress
            )
        ) {

            $keyboard->addRow(
                InlineKeyboardButton::make(
                    '🟡 Начать работу',

                    callback_data:
                    "order:status:{$id}:in_progress"
                )
            );
        }

        if (
            $order->status->canChangeTo(
                OrderStatus::Completed
            )
        ) {

            $keyboard->addRow(
                InlineKeyboardButton::make(
                    '✅ Завершить заказ',

                    callback_data:
                    "order:status:{$id}:completed"
                )
            );
        }

        if (
            $order->status->canChangeTo(
                OrderStatus::Cancelled
            )
        ) {

            $keyboard->addRow(
                InlineKeyboardButton::make(
                    '❌ Отменить заказ',

                    callback_data:
                    "order:confirm:{$id}:cancelled"
                )
            );
        }


        if ($summary !== null) {

            if (
                $order->status !== OrderStatus::Cancelled
                && !$summary->isFullyPaid()
            ) {

                $keyboard->addRow(
                    InlineKeyboardButton::make(
                        '💰 Добавить оплату',

                        callback_data:
                        "payment:add:{$id}"
                    )
                );

                $keyboard->addRow(
                    InlineKeyboardButton::make(
                        '✅ Оплатить остаток',

                        callback_data:
                        "payment:remaining:{$id}"
                    )
                );
            }

            $keyboard->addRow(
                InlineKeyboardButton::make(
                    '📜 История платежей',

                    callback_data:
                    "payment:history:{$id}"
                )
            );
        }


        $keyboard->addRow(
            InlineKeyboardButton::make(
                '⬅️ К списку заказов',

                callback_data:
                "order:list:{$filter}:{$page}"
            )
        );

        return $keyboard;
    }

    public static function confirmCancel(
        int $orderId
    ): InlineKeyboardMarkup {

        return InlineKeyboardMarkup::make()

            ->addRow(
                InlineKeyboardButton::make(
                    'Да, отменить',

                    callback_data:
                    "order:status:{$orderId}:cancelled"
                )
            )

            ->addRow(
                InlineKeyboardButton::make(
                    'Нет, вернуться',

                    callback_data:
                    "order:view:{$orderId}:all:1"
                )
            );
    }
}