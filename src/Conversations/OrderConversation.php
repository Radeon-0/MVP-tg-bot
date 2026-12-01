<?php

declare(strict_types=1);

namespace App\Conversations;

use App\DTO\RoomData;
use App\DTO\CalculationResult;

use App\Enums\CalculationType;
use App\Enums\ConversationStep;

use App\Keyboards\MainKeyboard;
use App\Keyboards\CalculationKeyboard;

use App\Models\UserSession;
use App\Handlers\ReportHandler;
use App\Services\SessionService;
use App\Services\OrderService;

use App\Repositories\UserRepository;
use App\Calculators\WallpaperCalculator;
use App\Handlers\OrderHandler;
use SergiX44\Nutgram\Nutgram;
use App\Handlers\StatisticsHandler;
use InvalidArgumentException;
use RuntimeException;
use PDO;

final class OrderConversation
{
    public function __construct(
        private readonly SessionService $sessionService,
        private readonly OrderService $orderService,
        private readonly UserRepository $userRepository,
        private readonly WallpaperCalculator $calculator,
        private readonly PDO $pdo,
        private readonly OrderHandler $orderHandler,
        private readonly PaymentConversation $paymentConversation,
        private readonly StatisticsHandler $statisticsHandler,
        private readonly StatisticsConversation $statisticsConversation,
        private readonly ReportHandler $reportHandler,
        private readonly ReportConversation $reportConversation
    ) {
    }

    public function handle(Nutgram $bot): void
    {
        $telegramUser = $bot->user();

        $text = $bot->message()?->text;

        if ($telegramUser === null || $text === null) {
            return;
        }

        // Работаем только в личных чатах.
        if ($bot->chatId() !== $telegramUser->id) {
            return;
        }

        $user = $this->userRepository
            ->findByTelegramId($telegramUser->id);

        if ($user === null) {
            $bot->sendMessage('Сначала отправьте /start');
            return;
        }

        $text = trim($text);

        $userId = $user->id;

        // Не позволяем двум запросам одного
        // пользователя одновременно менять сессию.
        $lockName = 'wallpaper_order_' . $userId;

        $stmt = $this->pdo->prepare(
            'SELECT GET_LOCK(:name, 5)'
        );

        $stmt->execute(['name' => $lockName]);

        if ((int) $stmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Не удалось заблокировать диалог'
            );
        }

        try {

            $this->process($bot, $userId, $text);

        } catch (InvalidArgumentException $exception) {

            $bot->sendMessage(
                '⚠️ ' . $exception->getMessage()
            );

        } finally {

            $stmt = $this->pdo->prepare(
                'SELECT RELEASE_LOCK(:name)'
            );

            $stmt->execute(['name' => $lockName]);
        }
    }

    private function process(
        Nutgram $bot,
        int $userId,
        string $text
    ): void {

        $session = $this->sessionService->get($userId);

        if (
            $session !== null
            && $session->currentStep->isReport()
        ) {

            if (
                $text === CalculationKeyboard::CANCEL
                || $text === '/cancel'
            ) {

                $this->sessionService->clear(
                    $userId
                );

                $bot->sendMessage(
                    text: '❌ Формирование отчёта отменено.',

                    reply_markup: MainKeyboard::make()
                );

                return;
            }

            $this->reportConversation->handle(
                $bot,
                $userId,
                $session,
                $text
            );

            return;
        }


        if (
            $session !== null
            && $session->currentStep->isStatistics()
        ) {

            if (
                $text === CalculationKeyboard::CANCEL
                || $text === '/cancel'
            ) {

                $this->sessionService->clear($userId);

                $bot->sendMessage(
                    text: '❌ Выбор периода отменён.',

                    reply_markup: MainKeyboard::make()
                );

                return;
            }

            $this->statisticsConversation->handle(
                $bot,
                $userId,
                $session,
                $text
            );

            return;
        }

        if (
            $session !== null
            && $session->currentStep->isPayment()
        ) {

            if (
                $text === CalculationKeyboard::CANCEL
                || $text === '/cancel'
            ) {

                $this->sessionService->clear($userId);

                $bot->sendMessage(
                    text: '❌ Регистрация оплаты отменена.',

                    reply_markup: MainKeyboard::make()
                );

                return;
            }

            $this->paymentConversation->handle(
                $bot,
                $userId,
                $session,
                $text
            );

            return;
        }

        if ($text === CalculationKeyboard::CANCEL
            || $text === '/cancel'
        ) {
            $this->sessionService->clear($userId);

            $bot->sendMessage(
                text: '❌ Создание заказа отменено.',
                reply_markup: MainKeyboard::make()
            );

            return;
        }

        if ($text === MainKeyboard::NEW_ORDER) {

            if ($session !== null) {
                $bot->sendMessage(
                    'У вас уже есть незавершённый расчёт. ' .
                    'Продолжите его или отправьте /cancel.'
                );

                return;
            }

            $this->sessionService->start($userId);

            $bot->sendMessage(
                text: 'Введите название или адрес объекта:',
                reply_markup: CalculationKeyboard::cancel()
            );

            return;
        }

        if ($session === null) {
            $this->showMenu($bot, $text);
            return;
        }

        // Не обрабатываем старые сообщения повторно.
        $messageId = $bot->message()->message_id;

        $lastMessageId = $session->payload['last_message_id']
            ?? 0;

        if ($messageId <= $lastMessageId) {
            return;
        }

        $payload = $session->payload;

        $payload['last_message_id'] = $messageId;

        $step = $session->currentStep;

        switch ($step) {

            case ConversationStep::ObjectName:

                $payload['object_name'] =
                    $this->validateName($text);

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::RoomName,
                    $payload,
                    'Введите название комнаты:'
                );

                break;

            case ConversationStep::RoomName:

                $payload['current_room'] = [
                    'room_name' => $this->validateName($text)
                ];

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::CalculationType,
                    $payload,
                    'Выберите способ расчёта:',
                    CalculationKeyboard::types()
                );

                break;

            case ConversationStep::CalculationType:

                $this->selectType(
                    $bot,
                    $userId,
                    $payload,
                    $text
                );

                break;

            case ConversationStep::Area:

                $payload['current_room']['area'] =
                    $this->number($text, false);

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::PricePerMeter,
                    $payload,
                    'Введите стоимость работы за м²:'
                );

                break;

            case ConversationStep::Length:

                $payload['current_room']['length'] =
                    $this->number($text, false, 3);

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::Width,
                    $payload,
                    'Введите ширину комнаты, м:'
                );

                break;

            case ConversationStep::Width:

                $payload['current_room']['width'] =
                    $this->number($text, false, 3);

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::Height,
                    $payload,
                    'Введите высоту потолков, м:'
                );

                break;

            case ConversationStep::Height:

                $payload['current_room']['height'] =
                    $this->number($text, false, 3);

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::WindowsArea,
                    $payload,
                    'Введите площадь окон, м², или 0:',
                    CalculationKeyboard::optional()
                );

                break;

            case ConversationStep::WindowsArea:

                $area = $this->number($text);

                $wallArea = $this->wallArea(
                    $payload['current_room']
                );

                if ($area >= $wallArea) {
                    throw new InvalidArgumentException(
                        'Площадь окон слишком большая'
                    );
                }

                $payload['current_room']['windows_area'] =
                    $area;

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::DoorsArea,
                    $payload,
                    'Введите площадь дверей, м², или 0:',
                    CalculationKeyboard::optional()
                );

                break;

            case ConversationStep::DoorsArea:

                $area = $this->number($text);

                $room = $payload['current_room'];

                $remainingArea = round(
                    $this->wallArea($room)
                    - $room['windows_area'],
                    2
                );

                if ($area >= $remainingArea) {
                    throw new InvalidArgumentException(
                        'Площадь дверей слишком большая'
                    );
                }

                $payload['current_room']['doors_area'] =
                    $area;

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::PricePerMeter,
                    $payload,
                    'Введите стоимость работы за м²:'
                );

                break;

            case ConversationStep::PricePerMeter:

                $payload['current_room']['price_per_meter'] =
                    $this->number($text);

                $this->advance(
                    $bot,
                    $userId,
                    ConversationStep::AdditionalPrice,
                    $payload,
                    'Стоимость дополнительных работ, ₽, или 0:',
                    CalculationKeyboard::optional()
                );

                break;

            case ConversationStep::AdditionalPrice:

                $payload['current_room']['additional_price'] =
                    $this->number($text);

                $this->finishRoom(
                    $bot,
                    $userId,
                    $payload
                );

                break;

            case ConversationStep::RoomAction:

                $this->roomAction(
                    $bot,
                    $userId,
                    $payload,
                    $text
                );

                break;
        }
    }

    private function selectType(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        if ($text === CalculationKeyboard::QUICK) {

            $payload['current_room']['calculation_type'] =
                CalculationType::Quick->value;

            $this->advance(
                $bot,
                $userId,
                ConversationStep::Area,
                $payload,
                'Введите площадь поклейки, м²:'
            );

            return;
        }

        if ($text === CalculationKeyboard::DETAILED) {

            $payload['current_room']['calculation_type'] =
                CalculationType::Detailed->value;

            $this->advance(
                $bot,
                $userId,
                ConversationStep::Length,
                $payload,
                'Введите длину комнаты, м:'
            );

            return;
        }

        throw new InvalidArgumentException(
            'Выберите тип расчёта с помощью кнопок'
        );
    }

    private function advance(
        Nutgram $bot,
        int $userId,
        ConversationStep $step,
        array $payload,
        string $message,
        $keyboard = null
    ): void {

        $this->sessionService->next(
            $userId,
            $step,
            $payload
        );

        $bot->sendMessage(
            text: $message,
            reply_markup: $keyboard
            ?? CalculationKeyboard::cancel()
        );
    }

    private function makeRoom(array $data): RoomData
    {
        return new RoomData(
            roomName: $data['room_name'],

            calculationType: CalculationType::from(
                $data['calculation_type']
            ),

            pricePerMeter: $data['price_per_meter'],

            area: $data['area'] ?? null,

            length: $data['length'] ?? null,

            width: $data['width'] ?? null,

            height: $data['height'] ?? null,

            windowsArea: $data['windows_area'] ?? 0,

            doorsArea: $data['doors_area'] ?? 0,

            additionalPrice:
            $data['additional_price'] ?? 0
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

    private function finishRoom(
        Nutgram $bot,
        int $userId,
        array $payload
    ): void {

        $room = $this->makeRoom(
            $payload['current_room']
        );

        $result = $this->calculateRoom($room);

        $payload['rooms'][] = $payload['current_room'];

        $payload['current_room'] = [];

        $price = $this->format($result->totalPrice);

        $area = $this->format($result->workingArea);

        $message = "✅ Комната добавлена!\n\n";

        $message .= "Комната: {$room->roomName}\n";

        $message .= "Площадь: {$area} м²\n";

        $message .= "Стоимость: {$price} ₽\n\n";

        $message .= $this->summary($payload);

        $this->advance(
            $bot,
            $userId,
            ConversationStep::RoomAction,
            $payload,
            $message,
            CalculationKeyboard::actions()
        );
    }

    private function roomAction(
        Nutgram $bot,
        int $userId,
        array $payload,
        string $text
    ): void {

        if ($text === CalculationKeyboard::ADD_ROOM) {

            if (count($payload['rooms']) >= 50) {
                throw new InvalidArgumentException(
                    'Максимум 50 комнат в одном заказе'
                );
            }

            $this->advance(
                $bot,
                $userId,
                ConversationStep::RoomName,
                $payload,
                'Введите название следующей комнаты:'
            );

            return;
        }

        if ($text === CalculationKeyboard::SAVE) {

            $rooms = array_map(
                fn(array $room): RoomData =>
                $this->makeRoom($room),

                $payload['rooms']
            );

            $order = $this->orderService->createOrder(
                userId: $userId,

                objectName: $payload['object_name'],

                rooms: $rooms,

                requestId: $payload['request_id']
            );

            $this->sessionService->clear($userId);

            $price = $this->format($order->totalPrice);

            $area = $this->format($order->totalArea);

            $message = "✅ Заказ сохранён!\n\n";

            $message .= "Заказ №{$order->id}\n";

            $message .= "Объект: {$order->objectName}\n";

            $message .= "Комнат: " . count($rooms) . "\n";

            $message .= "Площадь: {$area} м²\n";

            $message .= "Стоимость: {$price} ₽\n";

            $message .= "Статус: Новый заказ";

            $bot->sendMessage(
                text: $message,
                reply_markup: MainKeyboard::make()
            );

            return;
        }

        throw new InvalidArgumentException(
            'Выберите действие с помощью кнопок'
        );
    }

    private function summary(array $payload): string
    {
        $totalArea = 0;

        $totalPrice = 0;

        foreach ($payload['rooms'] as $data) {

            $room = $this->makeRoom($data);

            $result = $this->calculateRoom($room);

            $totalArea += $result->workingArea;

            $totalPrice += $result->totalPrice;
        }

        $count = count($payload['rooms']);

        return "📋 Текущий заказ\n\n"
            . "Комнат: {$count}\n"
            . "Площадь: {$this->format($totalArea)} м²\n"
            . "Итого: {$this->format($totalPrice)} ₽";
    }

    private function wallArea(array $room): float
    {
        return round(
            2 * ($room['length'] + $room['width'])
            * $room['height'],
            2
        );
    }

    private function number(
        string $text,
        bool $allowZero = true,
        int $scale = 2
    ): float {

        $text = str_replace(',', '.', trim($text));

        if (!preg_match('/^\d+(?:\.\d+)?$/D', $text)) {
            throw new InvalidArgumentException(
                'Введите корректное число, например 2,7'
            );
        }

        $value = round((float) $text, $scale);

        if (!is_finite($value) || $value > 100000) {
            throw new InvalidArgumentException(
                'Слишком большое значение'
            );
        }

        if (!$allowZero && $value <= 0) {
            throw new InvalidArgumentException(
                'Значение должно быть больше нуля'
            );
        }

        return $value;
    }

    private function validateName(string $text): string
    {
        $text = trim($text);

        if ($text === '' || mb_strlen($text) > 255) {
            throw new InvalidArgumentException(
                'Введите название от 1 до 255 символов'
            );
        }

        return $text;
    }

    private function format(float|string $value): string
    {
        return number_format(
            (float) $value,
            2,
            ',',
            ' '
        );
    }

    private function showMenu(
        Nutgram $bot,
        string $text
    ): void {

        if ($text === MainKeyboard::MY_ORDERS) {

            $this->orderHandler->showList($bot);

            return;
        }

        if ($text === MainKeyboard::COMPLETED) {

            $this->orderHandler->showList(
                $bot,
                'completed'
            );

            return;
        }

        if ($text === MainKeyboard::INCOME) {

            $this->statisticsHandler->showMenu(
                $bot
            );

            return;
        }

        if ($text === MainKeyboard::REPORT) {

            $this->reportHandler->showMenu(
                $bot
            );

            return;
        }

        $message = match ($text) {

            MainKeyboard::SETTINGS =>
            '⚙️ Настройки приложения',

            default =>
            'Выберите действие из главного меню'
        };

        $bot->sendMessage(
            text: $message,

            reply_markup: MainKeyboard::make()
        );
    }
}