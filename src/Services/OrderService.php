<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\DTO\RoomData;
use App\DTO\CalculationResult;

use App\Enums\OrderStatus;
use App\Enums\CalculationType;

use App\Repositories\OrderRepository;
use App\Repositories\RoomRepository;
use App\Calculators\WallpaperCalculator;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use PDO;

final class OrderService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly OrderRepository $orderRepository,
        private readonly RoomRepository $roomRepository,
        private readonly WallpaperCalculator $calculator
    ) {
    }

    public function createOrder(
        int $userId,
        string $objectName,
        array $rooms,
        ?string $clientName = null,
        ?string $clientPhone = null,
        ?string $notes = null,
        ?string $requestId = null
    ): Order {

        if ($requestId !== null) {
            $existingOrder = $this->orderRepository
                ->findByRequestId($requestId, $userId);

            if ($existingOrder !== null) {
                return $existingOrder;
            }
        }

        $objectName = trim($objectName);

        if ($objectName === '') {
            throw new InvalidArgumentException(
                'Название объекта не может быть пустым'
            );
        }

        if (mb_strlen($objectName) > 255) {
            throw new InvalidArgumentException(
                'Слишком длинное название объекта'
            );
        }

        if (empty($rooms)) {
            throw new InvalidArgumentException(
                'Добавьте хотя бы одну комнату'
            );
        }

        $this->pdo->beginTransaction();

        try {

            $orderId = $this->orderRepository->create(
                userId: $userId,
                objectName: $objectName,
                clientName: $clientName,
                clientPhone: $clientPhone,
                notes: $notes,
                requestId: $requestId
            );

            foreach ($rooms as $room) {

                if (!$room instanceof RoomData) {
                    throw new InvalidArgumentException(
                        'Ожидается объект RoomData'
                    );
                }

                $this->saveRoom($orderId, $room);
            }

            $this->orderRepository
                ->recalculateTotals($orderId);

            $order = $this->orderRepository->findById(
                $orderId,
                $userId
            ) ?? throw new RuntimeException(
                'Не удалось получить созданный заказ'
            );

            $this->pdo->commit();

            return $order;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function addRoom(
        int $orderId,
        int $userId,
        RoomData $room
    ): Order {

        $this->pdo->beginTransaction();

        try {

            $order = $this->orderRepository->lockById(
                $orderId,
                $userId
            );

            if ($order === null) {
                throw new RuntimeException(
                    'Заказ не найден'
                );
            }

            if (
                !in_array(
                    $order->status,
                    [
                        OrderStatus::Pending,
                        OrderStatus::InProgress
                    ],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Нельзя изменить завершённый или отменённый заказ'
                );
            }

            $this->saveRoom($orderId, $room);

            $this->orderRepository
                ->recalculateTotals($orderId);

            $updatedOrder = $this->orderRepository
                ->findById($orderId, $userId)
                ?? throw new RuntimeException(
                    'Не удалось получить заказ'
                );

            $this->pdo->commit();

            return $updatedOrder;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function getOrders(
        int $userId,
        int $limit = 20,
        int $offset = 0
    ): array {

        return $this->orderRepository->findByUserId(
            $userId,
            $limit,
            $offset
        );
    }

    public function getOrder(
        int $orderId,
        int $userId
    ): ?Order {

        return $this->orderRepository->findById(
            $orderId,
            $userId
        );
    }

    public function getRooms(
        int $orderId,
        int $userId
    ): array {

        return $this->roomRepository->findByOrderId(
            $orderId,
            $userId
        );
    }

    private function saveRoom(
        int $orderId,
        RoomData $room
    ): void {

        if (trim($room->roomName) === '') {
            throw new InvalidArgumentException(
                'Название комнаты не может быть пустым'
            );
        }

        if (mb_strlen($room->roomName) > 255) {
            throw new InvalidArgumentException(
                'Слишком длинное название комнаты'
            );
        }

        $result = $this->calculateRoom($room);

        $this->roomRepository->create(
            $orderId,
            $room,
            $result
        );
    }

    private function calculateRoom(
        RoomData $room
    ): CalculationResult {

        return match ($room->calculationType) {

            CalculationType::Quick =>
            $this->calculator->calculateQuick(
                area: $room->area ?? 0,
                pricePerMeter: $room->pricePerMeter,
                additionalPrice: $room->additionalPrice
            ),

            CalculationType::Detailed =>
            $this->calculator->calculateDetailed(
                length: $room->length ?? 0,
                width: $room->width ?? 0,
                height: $room->height ?? 0,
                pricePerMeter: $room->pricePerMeter,
                windowsArea: $room->windowsArea,
                doorsArea: $room->doorsArea,
                additionalPrice: $room->additionalPrice
            )
        };
    }

    public function getPage(
        int $userId,
        int $page = 1,
        ?OrderStatus $status = null
    ): array {

        $perPage = 5;

        $total = $this->orderRepository
            ->countByUser($userId, $status);

        $totalPages = max(
            1,
            (int) ceil($total / $perPage)
        );

        $page = max(
            1,
            min($page, $totalPages)
        );

        $offset = ($page - 1) * $perPage;

        $orders = $this->orderRepository->paginate(
            userId: $userId,
            status: $status,
            limit: $perPage,
            offset: $offset
        );

        return [
            'orders' => $orders,
            'page' => $page,
            'total_pages' => $totalPages,
            'total' => $total
        ];
    }

    public function changeStatus(
        int $orderId,
        int $userId,
        OrderStatus $newStatus
    ): Order {

        $this->pdo->beginTransaction();

        try {

            $order = $this->orderRepository->lockById(
                $orderId,
                $userId
            );

            if ($order === null) {
                throw new \DomainException(
                    'Заказ не найден'
                );
            }

            // Защита от повторного изменения статуса.

            if ($order->status === $newStatus) {

                $this->pdo->commit();

                return $order;
            }

            // Проверяем допустимость перехода.

            if (!$order->status->canChangeTo($newStatus)) {

                throw new \DomainException(
                    'Невозможно изменить статус заказа'
                );
            }

            // Защита от отмены оплаченного заказа.

            if ($newStatus === OrderStatus::Cancelled) {

                $stmt = $this->pdo->prepare(
                    'SELECT COUNT(*)
                 FROM payments
                 WHERE order_id = :order_id'
                );

                $stmt->execute([
                    'order_id' => $orderId
                ]);

                $paymentCount = (int) $stmt->fetchColumn();

                if ($paymentCount > 0) {

                    throw new \DomainException(
                        'Нельзя отменить заказ, по которому '
                        . 'уже получена оплата'
                    );
                }
            }

            // Обновляем статус заказа.

            $this->orderRepository->updateStatus(
                $orderId,
                $userId,
                $newStatus
            );

            $updatedOrder = $this->orderRepository
                ->findById($orderId, $userId);

            if ($updatedOrder === null) {

                throw new RuntimeException(
                    'Не удалось получить заказ'
                );
            }

            $this->pdo->commit();

            return $updatedOrder;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

}