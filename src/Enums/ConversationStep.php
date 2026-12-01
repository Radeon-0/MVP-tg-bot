<?php

declare(strict_types=1);

namespace App\Enums;

enum ConversationStep: string
{
    case ObjectName = 'object_name';

    case RoomName = 'room_name';

    case CalculationType = 'calculation_type';

    case Area = 'area';

    case Length = 'length';

    case Width = 'width';

    case Height = 'height';

    case WindowsArea = 'windows_area';

    case DoorsArea = 'doors_area';

    case PricePerMeter = 'price_per_meter';

    case AdditionalPrice = 'additional_price';

    case RoomAction = 'room_action';

    case PaymentAmount = 'payment_amount';

    case PaymentMethod = 'payment_method';

    case PaymentConfirm = 'payment_confirm';

    case StatisticsStartDate = 'statistics_start_date';

    case StatisticsEndDate = 'statistics_end_date';

    case ReportStartDate = 'report_start_date';

    case ReportEndDate = 'report_end_date';


    public function isPayment(): bool
    {
        return match ($this) {
            self::PaymentAmount,
            self::PaymentMethod,
            self::PaymentConfirm => true,

            default => false
        };
    }

    public function isStatistics(): bool
    {
        return match ($this) {

            self::StatisticsStartDate,
            self::StatisticsEndDate => true,

            default => false
        };
    }

    public function isReport(): bool
    {
        return match ($this) {

            self::ReportStartDate,
            self::ReportEndDate => true,

            default => false
        };
    }


}

