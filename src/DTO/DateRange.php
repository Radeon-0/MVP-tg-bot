<?php

declare(strict_types=1);

namespace App\DTO;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class DateRange
{
    public function __construct(
        public ?DateTimeImmutable $start,
        public ?DateTimeImmutable $endExclusive
    ) {
        if (
            $start !== null
            && $endExclusive !== null
            && $start >= $endExclusive
        ) {
            throw new InvalidArgumentException(
                'Некорректный диапазон дат'
            );
        }
    }

    public function startUtc(): ?string
    {
        return $this->start
            ?->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    public function endUtc(): ?string
    {
        return $this->endExclusive
            ?->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    public function label(): string
    {
        if (
            $this->start === null
            && $this->endExclusive === null
        ) {
            return 'За всё время';
        }

        $start = $this->start
            ?->format('d.m.Y') ?? 'Начало';

        $end = $this->endExclusive
            ?->modify('-1 day')
            ->format('d.m.Y') ?? 'Настоящее время';

        return "{$start} — {$end}";
    }
}