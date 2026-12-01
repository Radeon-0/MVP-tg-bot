<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\DateRange;
use App\DTO\IncomeStatistics;

use App\Enums\ReportPeriod;

use App\Repositories\StatisticsRepository;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class StatisticsService
{
    private readonly DateTimeZone $timezone;

    public function __construct(
        private readonly StatisticsRepository $repository,
        string $timezone = 'UTC'
    ) {
        $this->timezone = new DateTimeZone($timezone);
    }

    public function getRange(
        ReportPeriod $period,
        ?DateTimeImmutable $now = null
    ): DateRange {

        $now = ($now ?? new DateTimeImmutable('now'))
            ->setTimezone($this->timezone);

        $today = $now->setTime(0, 0, 0);

        $tomorrow = $today->modify('+1 day');

        $weekStart = $today->modify(
            'monday this week'
        );

        $monthStart = $today->modify(
            'first day of this month'
        );

        return match ($period) {

            ReportPeriod::Today => new DateRange(
                $today,
                $tomorrow
            ),

            ReportPeriod::Yesterday => new DateRange(
                $today->modify('-1 day'),
                $today
            ),

            ReportPeriod::Week => new DateRange(
                $weekStart,
                $tomorrow
            ),

            ReportPeriod::Month => new DateRange(
                $monthStart,
                $tomorrow
            ),

            ReportPeriod::PreviousMonth => new DateRange(
                $monthStart->modify('-1 month'),
                $monthStart
            ),

            ReportPeriod::AllTime => new DateRange(
                null,
                null
            ),

            ReportPeriod::Custom => throw
            new InvalidArgumentException(
                'Укажите начало и конец периода'
            )
        };
    }

    public function getCustomRange(
        string $startDate,
        string $endDate
    ): DateRange {

        $start = $this->parseDate($startDate);

        $end = $this->parseDate($endDate);

        if ($start > $end) {

            throw new InvalidArgumentException(
                'Начальная дата не может быть '
                . 'позже конечной'
            );
        }

        return new DateRange(
            $start,
            $end->modify('+1 day')
        );
    }

    public function getStatistics(
        int $userId,
        ReportPeriod $period
    ): IncomeStatistics {

        return $this->repository->getStatistics(
            $userId,
            $this->getRange($period)
        );
    }

    public function getCustomStatistics(
        int $userId,
        string $startDate,
        string $endDate
    ): IncomeStatistics {

        return $this->repository->getStatistics(
            $userId,
            $this->getCustomRange(
                $startDate,
                $endDate
            )
        );
    }

    private function parseDate(
        string $value
    ): DateTimeImmutable {

        $value = trim($value);

        $date = DateTimeImmutable::createFromFormat(
            '!d.m.Y',
            $value,
            $this->timezone
        );

        if (
            $date === false
            || $date->format('d.m.Y') !== $value
            || (int) $date->format('Y') < 1000
            || (int) $date->format('Y') > 9998
        ) {

            throw new InvalidArgumentException(
                'Введите корректную дату '
                . 'в формате ДД.ММ.ГГГГ'
            );
        }

        return $date;
    }
}