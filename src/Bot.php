<?php

declare(strict_types=1);

namespace App;

use App\Commands\StartCommand;
use App\Commands\HelpCommand;

use App\Database\Connection;

use App\Repositories\UserRepository;
use App\Repositories\OrderRepository;
use App\Repositories\RoomRepository;
use App\Repositories\SessionRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\StatisticsRepository;
use App\Repositories\ReportRepository;

use App\Services\UserService;
use App\Services\OrderService;
use App\Services\SessionService;
use App\Services\PaymentService;
use App\Services\StatisticsService;
use App\Services\ReportService;

use App\Calculators\WallpaperCalculator;

use App\Conversations\OrderConversation;
use App\Conversations\PaymentConversation;
use App\Conversations\StatisticsConversation;
use App\Conversations\ReportConversation;

use App\Handlers\OrderHandler;
use App\Handlers\PaymentHandler;
use App\Handlers\StatisticsHandler;
use App\Handlers\ReportHandler;

use App\Reports\ExcelReportGenerator;
use App\Reports\ReportSender;

use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\RunningMode\Webhook;

final class Bot
{
    private Nutgram $bot;

    public function __construct(
        string $token,
        string $secret
    ) {

        $this->bot = new Nutgram($token);

        $webhook = new Webhook(
            secretToken: $secret
        );

        $webhook->setSafeMode(true);

        $this->bot->setRunningMode($webhook);

        $this->registerCommands();
    }

    private function registerCommands(): void
    {
        // ==============================
        // База данных
        // ==============================

        $config = require dirname(__DIR__)
            . '/config/database.php';

        $connection = new Connection($config);

        $pdo = $connection->getPdo();

        $timezone = $_ENV['APP_TIMEZONE'] ?? 'UTC';

        // ==============================
        // Репозитории
        // ==============================

        $userRepository = new UserRepository($pdo);

        $orderRepository = new OrderRepository($pdo);

        $roomRepository = new RoomRepository($pdo);

        $sessionRepository = new SessionRepository($pdo);

        $paymentRepository = new PaymentRepository($pdo);

        $statisticsRepository =
            new StatisticsRepository($pdo);

        $reportRepository = new ReportRepository(
            $pdo
        );

        // ==============================
        // Калькулятор
        // ==============================

        $calculator = new WallpaperCalculator();

        // ==============================
        // Сервисы
        // ==============================

        $userService = new UserService(
            $userRepository
        );

        $orderService = new OrderService(
            $pdo,
            $orderRepository,
            $roomRepository,
            $calculator
        );

        $sessionService = new SessionService(
            $sessionRepository
        );

        $paymentService = new PaymentService(
            $pdo,
            $orderRepository,
            $paymentRepository
        );

        $statisticsService = new StatisticsService(
            $statisticsRepository,
            $timezone
        );

        $reportService = new ReportService(
            $pdo,
            $reportRepository,
            $statisticsRepository,
            $statisticsService
        );

        // ==============================
        // Excel
        // ==============================

        $excelGenerator = new ExcelReportGenerator(
            directory: dirname(__DIR__)
            . '/storage/reports',

            timezone: $timezone
        );

        $reportSender = new ReportSender(
            $excelGenerator
        );

        // ==============================
        // Диалоги
        // ==============================

        $paymentConversation = new PaymentConversation(
            $sessionService,
            $paymentService,
            $orderService
        );

        $statisticsConversation =
            new StatisticsConversation(
                $sessionService,
                $statisticsService
            );

        $reportConversation = new ReportConversation(
            $sessionService,
            $statisticsService,
            $reportService,
            $reportSender
        );

        // ==============================
        // Обработчики
        // ==============================

        $orderHandler = new OrderHandler(
            $orderService,
            $userRepository,
            $sessionService,
            $paymentService
        );

        $paymentHandler = new PaymentHandler(
            $paymentConversation,
            $paymentService,
            $userRepository,
            $sessionService,
            $pdo
        );

        $statisticsHandler = new StatisticsHandler(
            $statisticsService,
            $statisticsConversation,
            $userRepository,
            $sessionService,
            $pdo
        );

        $reportHandler = new ReportHandler(
            $reportService,
            $reportSender,
            $reportConversation,
            $userRepository,
            $sessionService,
            $pdo
        );

        // ==============================
        // Основной диалог
        // ==============================

        $conversation = new OrderConversation(
            $sessionService,
            $orderService,
            $userRepository,
            $calculator,
            $pdo,
            $orderHandler,
            $paymentConversation,
            $statisticsHandler,
            $statisticsConversation,
            $reportHandler,
            $reportConversation
        );

        // ==============================
        // Команды
        // ==============================

        $startCommand = new StartCommand(
            $userService
        );

        $this->bot->onCommand(
            'start',
            [$startCommand, '__invoke']
        );

        $this->bot->onCommand(
            'help',
            HelpCommand::class
        );

        $this->bot->onCommand(
            'cancel',
            [$conversation, 'handle']
        );

        // ==============================
        // Inline-кнопки
        // ==============================

        $this->bot->onCallbackQueryData(
            'order:.*',
            [$orderHandler, 'callback']
        );

        $this->bot->onCallbackQueryData(
            'payment:.*',
            [$paymentHandler, 'callback']
        );

        $this->bot->onCallbackQueryData(
            'statistics:.*',
            [$statisticsHandler, 'callback']
        );

        $this->bot->onCallbackQueryData(
            'report:.*',
            [$reportHandler, 'callback']
        );

        // ==============================
        // Текстовые сообщения
        // ==============================

        $this->bot->onText(
            '(?s).+',
            [$conversation, 'handle']
        );
    }

    public function run(): void
    {
        $this->bot->run();
    }
}