<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly int $telegramId,
        public readonly ?string $username,
        public readonly string $firstName,
        public readonly ?string $lastName
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            telegramId: (int) $data['telegram_id'],
            username: $data['username'],
            firstName: $data['first_name'],
            lastName: $data['last_name']
        );
    }
}