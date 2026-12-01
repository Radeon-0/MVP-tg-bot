<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ConversationStep;
use App\Models\UserSession;
use App\Repositories\SessionRepository;

final class SessionService
{
    public function __construct(
        private readonly SessionRepository $repository
    ) {
    }

    public function start(int $userId): void
    {
        $this->repository->save(
            userId: $userId,
            step: ConversationStep::ObjectName,
            payload: [
                'request_id' => bin2hex(random_bytes(16)),
                'object_name' => null,
                'rooms' => [],
                'current_room' => []
            ]
        );
    }

    public function get(int $userId): ?UserSession
    {
        return $this->repository->find($userId);
    }

    public function next(
        int $userId,
        ConversationStep $step,
        array $payload
    ): void {

        $this->repository->save(
            $userId,
            $step,
            $payload
        );
    }

    public function clear(int $userId): void
    {
        $this->repository->delete($userId);
    }
}