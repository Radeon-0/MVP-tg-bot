<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use RuntimeException;

final class UserService
{
    public function __construct(
        private readonly UserRepository $repository
    ) {
    }

    public function register(
        int $telegramId,
        ?string $username,
        string $firstName,
        ?string $lastName
    ): User {
        $this->repository->save(
            telegramId: $telegramId,
            username: $username,
            firstName: $firstName,
            lastName: $lastName
        );

        return $this->repository
            ->findByTelegramId($telegramId)
            ?? throw new RuntimeException(
                'Не удалось получить пользователя'
            );
    }
}