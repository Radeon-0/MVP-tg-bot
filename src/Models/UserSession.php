<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConversationStep;

final readonly class UserSession
{
    public function __construct(
        public int $userId,
        public ConversationStep $currentStep,
        public array $payload,
        public string $updatedAt
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],

            currentStep: ConversationStep::from(
                $data['current_step']
            ),

            payload: json_decode(
                $data['payload'],
                true,
                512,
                JSON_THROW_ON_ERROR
            ),

            updatedAt: $data['updated_at']
        );
    }
}