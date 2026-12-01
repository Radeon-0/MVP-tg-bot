<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentType;
use App\Support\Money;

final readonly class Payment
{
    public function __construct(
        public int $id,
        public int $orderId,
        public string $amount,
        public PaymentType $paymentType,
        public ?string $notes,
        public string $paidAt,
        public string $createdAt,
        public ?string $requestId
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],

            orderId: (int) $data['order_id'],

            amount: (string) $data['amount'],

            paymentType: PaymentType::from(
                $data['payment_type']
            ),

            notes: $data['notes'],

            paidAt: $data['paid_at'],

            createdAt: $data['created_at'],

            requestId: $data['request_id'] ?? null
        );
    }

    public function getAmountKopecks(): int
    {
        return Money::toKopecks($this->amount);
    }

    public function formattedAmount(): string
    {
        return Money::format(
            $this->getAmountKopecks()
        );
    }
}