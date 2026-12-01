<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\UserSession;
use App\Enums\ConversationStep;
use PDO;

final class SessionRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function find(int $userId): ?UserSession
    {
        $sql = '
            SELECT *
            FROM user_sessions
            WHERE user_id = :user_id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId
        ]);

        $data = $stmt->fetch();

        return $data
            ? UserSession::fromArray($data)
            : null;
    }

    public function save(
        int $userId,
        ConversationStep $step,
        array $payload
    ): void {

        $sql = '
            INSERT INTO user_sessions (
                user_id,
                current_step,
                payload
            )
            VALUES (
                :user_id,
                :current_step,
                :payload
            ) AS new_session

            ON DUPLICATE KEY UPDATE
                current_step = new_session.current_step,
                payload = new_session.payload
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,

            'current_step' => $step->value,

            'payload' => json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE
                | JSON_THROW_ON_ERROR
            )
        ]);
    }

    public function delete(int $userId): void
    {
        $sql = '
            DELETE FROM user_sessions
            WHERE user_id = :user_id
        ';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId
        ]);
    }
}