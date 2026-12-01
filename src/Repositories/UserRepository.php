<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use PDO;

final class UserRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findByTelegramId(
        int $telegramId
    ): ?User {
        $sql = '
            SELECT *
            FROM users
            WHERE telegram_id = :telegram_id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'telegram_id' => $telegramId
        ]);

        $data = $stmt->fetch();

        return $data
            ? User::fromArray($data)
            : null;
    }

    public function save(
        int $telegramId,
        ?string $username,
        string $firstName,
        ?string $lastName
    ): void {
        $sql = '
            INSERT INTO users (
                telegram_id,
                username,
                first_name,
                last_name
            )
            VALUES (
                :telegram_id,
                :username,
                :first_name,
                :last_name
            ) AS new_user
            ON DUPLICATE KEY UPDATE
                username = new_user.username,
                first_name = new_user.first_name,
                last_name = new_user.last_name
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'telegram_id' => $telegramId,
            'username' => $username,
            'first_name' => $firstName,
            'last_name' => $lastName
        ]);
    }
}