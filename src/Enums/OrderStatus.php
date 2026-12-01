<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Новый заказ',
            self::InProgress => 'В работе',
            self::Completed => 'Завершён',
            self::Cancelled => 'Отменён',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => '🆕',
            self::InProgress => '🟡',
            self::Completed => '✅',
            self::Cancelled => '❌',
        };
    }

    public function canChangeTo(self $status): bool
    {
        return match ($this) {

            self::Pending => in_array(
                $status,
                [
                    self::InProgress,
                    self::Completed,
                    self::Cancelled
                ],
                true
            ),

            self::InProgress => in_array(
                $status,
                [
                    self::Completed,
                    self::Cancelled
                ],
                true
            ),

            self::Completed,
            self::Cancelled => false
        };
    }
}