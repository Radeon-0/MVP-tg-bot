<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Enums\OrderStatus;
use App\Models\User;

use App\Keyboards\OrderKeyboard;

use App\Repositories\UserRepository;

use App\Services\OrderService;
use App\Services\SessionService;
use App\Services\PaymentService;
use SergiX44\Nutgram\Nutgram;

use DomainException;

final class OrderHandler
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly UserRepository $userRepository,
        private readonly SessionService $sessionService,
        private readonly PaymentService $paymentService
    ) {
    }

    public function showList(
        Nutgram $bot,
        string $filter = 'all',
        int $page = 1
    ): void {

        $user = $this->getUser($bot);

        if ($user === null) {
            return;
        }

        $status = $this->parseFilter($filter);

        $result = $this->orderService->getPage(
            userId: $user->id,
            page: $page,
            status: $status
        );

        $title = $status === null
            ? 'Все заказы'
            : $status->label();

        $message = "📋 {$title}\n\n";

        $message .= "Всего заказов: ";

        $message .= $result['total'] . "\n";

        if (empty($result['orders'])) {

            $message .= "\nЗаказов пока нет.";

        } else {

            $message .= "\nВыберите заказ:";
        }

        $bot->sendMessage(
            text: $message,

            reply_markup: OrderKeyboard::orders(
                orders: $result['orders'],
                page: $result['page'],
                totalPages: $result['total_pages'],
                filter: $filter
            )
        );
    }

    public function showOrder(
        Nutgram $bot,
        int $orderId,
        string $filter = 'all',
        int $page = 1
    ): void {

        $user = $this->getUser($bot);

        if ($user === null) {
            return;
        }

        $order = $this->orderService->getOrder(
            $orderId,
            $user->id
        );

        if ($order === null) {
            $bot->sendMessage('Заказ не найден');
            return;
        }

        $rooms = $this->orderService->getRooms(
            $orderId,
            $user->id
        );

        $icon = $order->status->icon();

        $status = $order->status->label();

        $message = "📋 Заказ №{$order->id}\n\n";

        $message .= "Объект: {$order->objectName}\n";

        $message .= "Статус: {$icon} {$status}\n";

        $message .= "Комнат: " . count($rooms) . "\n\n";

        $message .= "🚪 Помещения:\n\n";

        // Ограничиваем длину сообщения Telegram.
        foreach (array_slice($rooms, 0, 10) as $room) {

            $name = mb_strimwidth(
                $room->roomName,
                0,
                50,
                '…'
            );

            $area = $this->format($room->workingArea);

            $rate = $this->format($room->pricePerMeter);

            $price = $this->format($room->totalPrice);

            $message .= "• {$name}\n";

            $message .= "  Площадь: {$area} м²\n";

            $message .= "  Тариф: {$rate} ₽/м²\n";

            $message .= "  Стоимость: {$price} ₽\n\n";
        }

        if (count($rooms) > 10) {

            $remaining = count($rooms) - 10;

            $message .= "И ещё {$remaining} помещений.\n\n";
        }

        $totalArea = $this->format($order->totalArea);

        $totalPrice = $this->format($order->totalPrice);

        $message .= "━━━━━━━━━━━━━━\n";

        $message .= "Площадь: {$totalArea} м²\n";

        $message .= "💰 Итого: {$totalPrice} ₽\n\n";

        $message .= "Создан: {$order->createdAt}\n";

        if ($order->completedAt !== null) {

            $message .= "Завершён: {$order->completedAt}\n";
        }

        $summary = $this->paymentService->getSummary(
            $orderId,
            $user->id
        );

        $message .= "\n━━━━━━━━━━━━━━\n";

        $message .= "💰 Финансовая информация\n\n";

        $message .= 'Стоимость: '
            . $summary->formattedTotal() . "\n";

        $message .= 'Получено: '
            . $summary->formattedPaid() . "\n";

        $message .= 'Остаток: '
            . $summary->formattedRemaining() . "\n";

        $message .= 'Платежей: '
            . $summary->paymentCount . "\n\n";

        if ($order->status === OrderStatus::Cancelled) {

            $message .= '❌ Заказ отменён';

        } elseif ($summary->isFullyPaid()) {

            $message .= '✅ Полностью оплачен';

        } elseif ($summary->paidKopecks > 0) {

            $message .= '🟡 Частично оплачен';

        } else {

            $message .= '🔴 Не оплачен';
        }

        $bot->sendMessage(
            text: $message,

            reply_markup: OrderKeyboard::details(
                order: $order,

                filter: $filter,

                page: $page,

                summary: $summary
            )
        );
    }

    public function callback(Nutgram $bot): void
    {
        $bot->answerCallbackQuery();

        $user = $this->getUser($bot);

        if ($user === null) {
            return;
        }

        if ($this->sessionService->get($user->id) !== null) {

            $bot->sendMessage(
                'Сначала завершите текущий расчёт ' .
                'или отправьте /cancel'
            );

            return;
        }

        $data = $bot->callbackQuery()?->data ?? '';

        $parts = explode(':', $data);

        $action = $parts[1] ?? '';

        try {

            switch ($action) {

                case 'noop':
                    return;

                case 'list':

                    $filter = $parts[2] ?? 'all';

                    $page = max(
                        1,
                        (int) ($parts[3] ?? 1)
                    );

                    $this->showList(
                        $bot,
                        $filter,
                        $page
                    );

                    break;

                case 'view':

                    $orderId = (int) ($parts[2] ?? 0);

                    $filter = $parts[3] ?? 'all';

                    $page = max(
                        1,
                        (int) ($parts[4] ?? 1)
                    );

                    $this->showOrder(
                        $bot,
                        $orderId,
                        $filter,
                        $page
                    );

                    break;

                case 'confirm':

                    $orderId = (int) ($parts[2] ?? 0);

                    $order = $this->orderService
                        ->getOrder($orderId, $user->id);

                    if ($order === null) {

                        throw new DomainException(
                            'Заказ не найден'
                        );
                    }

                    if (!$order->status->canChangeTo(
                        OrderStatus::Cancelled
                    )) {

                        throw new DomainException(
                            'Этот заказ нельзя отменить'
                        );
                    }

                    $bot->sendMessage(
                        text: "Отменить заказ №{$orderId}?",

                        reply_markup:
                        OrderKeyboard::confirmCancel(
                            $orderId
                        )
                    );

                    break;

                case 'status':

                    $orderId = (int) ($parts[2] ?? 0);

                    $status = OrderStatus::tryFrom(
                        $parts[3] ?? ''
                    );

                    if ($status === null) {

                        throw new DomainException(
                            'Некорректный статус заказа'
                        );
                    }

                    $this->orderService->changeStatus(
                        orderId: $orderId,
                        userId: $user->id,
                        newStatus: $status
                    );

                    $bot->sendMessage(
                        '✅ Статус заказа обновлён'
                    );

                    $this->showOrder(
                        $bot,
                        $orderId
                    );

                    break;

                default:

                    throw new DomainException(
                        'Неизвестное действие'
                    );
            }

        } catch (DomainException $exception) {

            $bot->sendMessage(
                '⚠️ ' . $exception->getMessage()
            );
        }
    }

    private function getUser(Nutgram $bot): ?User
    {
        $telegramUser = $bot->user();

        if ($telegramUser === null) {
            return null;
        }

        if ($bot->chatId() !== $telegramUser->id) {
            return null;
        }

        $user = $this->userRepository
            ->findByTelegramId($telegramUser->id);

        if ($user === null) {

            $bot->sendMessage(
                'Сначала отправьте /start'
            );
        }

        return $user;
    }

    private function parseFilter(
        string $filter
    ): ?OrderStatus {

        if ($filter === 'all') {
            return null;
        }

        return OrderStatus::tryFrom($filter)
            ?? throw new DomainException(
                'Некорректный фильтр'
            );
    }

    private function format(string $value): string
    {
        return number_format(
            (float) $value,
            2,
            ',',
            ' '
        );
    }
}