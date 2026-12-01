<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Payment;
use App\DTO\PaymentSummary;

use App\Enums\OrderStatus;
use App\Enums\PaymentType;

use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;

use App\Support\Money;

use InvalidArgumentException;
use DomainException;
use RuntimeException;
use Throwable;
use PDO;

final class PaymentService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly OrderRepository $orderRepository,
        private readonly PaymentRepository $paymentRepository
    ) {
    }

    public function addPayment(
        int $orderId,
        int $userId,
        string $amount,
        PaymentType $paymentType,
        string $requestId,
        ?string $notes = null
    ): Payment {

        $amountKopecks = Money::toKopecks($amount);

        if ($amountKopecks <= 0) {
            throw new InvalidArgumentException(
                'Сумма платежа должна быть больше нуля'
            );
        }

        if (!preg_match('/^[a-f0-9]{32}$/D', $requestId)) {
            throw new InvalidArgumentException(
                'Некорректный идентификатор платежа'
            );
        }

        if ($notes !== null && mb_strlen($notes) > 500) {
            throw new InvalidArgumentException(
                'Комментарий слишком длинный'
            );
        }

        $this->pdo->beginTransaction();

        try {

            // Блокируем заказ до окончания транзакции.
            $order = $this->orderRepository->lockById(
                $orderId,
                $userId
            );

            if ($order === null) {
                throw new DomainException(
                    'Заказ не найден'
                );
            }

            // Проверяем повторное сохранение платежа.
            $existingPayment = $this->paymentRepository
                ->findByRequestId(
                    $requestId,
                    $userId
                );

            if ($existingPayment !== null) {

                if (
                    $existingPayment->orderId !== $orderId
                    || $existingPayment->getAmountKopecks()
                    !== $amountKopecks
                    || $existingPayment->paymentType
                    !== $paymentType
                    || $existingPayment->notes !== $notes
                ) {
                    throw new DomainException(
                        'Идентификатор платежа уже используется'
                    );
                }

                $this->pdo->commit();

                return $existingPayment;
            }

            if ($order->status === OrderStatus::Cancelled) {
                throw new DomainException(
                    'Нельзя добавить оплату к отменённому заказу'
                );
            }

            $summary = $this->paymentRepository
                ->getSummary($orderId, $userId);

            if ($summary === null) {
                throw new RuntimeException(
                    'Не удалось получить информацию об оплате'
                );
            }

            if ($summary->isFullyPaid()) {
                throw new DomainException(
                    'Заказ уже полностью оплачен'
                );
            }

            if (
                $amountKopecks
                > $summary->remainingKopecks()
            ) {
                throw new DomainException(
                    'Сумма платежа превышает задолженность. '
                    . 'Остаток: '
                    . $summary->formattedRemaining()
                );
            }

            $paymentId = $this->paymentRepository->create(
                orderId: $orderId,

                amountKopecks: $amountKopecks,

                paymentType: $paymentType,

                requestId: $requestId,

                notes: $notes
            );

            $payment = $this->paymentRepository->findById(
                $paymentId,
                $userId
            );

            if ($payment === null) {
                throw new RuntimeException(
                    'Не удалось получить созданный платёж'
                );
            }

            $this->pdo->commit();

            return $payment;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function getSummary(
        int $orderId,
        int $userId
    ): PaymentSummary {

        return $this->paymentRepository
            ->getSummary($orderId, $userId)

            ?? throw new DomainException(
                'Заказ не найден'
            );
    }

    public function getPayments(
        int $orderId,
        int $userId
    ): array {

        $this->getSummary($orderId, $userId);

        return $this->paymentRepository->findByOrderId(
            $orderId,
            $userId
        );
    }
}