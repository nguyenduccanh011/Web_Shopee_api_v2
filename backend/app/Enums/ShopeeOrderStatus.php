<?php

namespace App\Enums;

enum ShopeeOrderStatus: string
{
    case UNPAID = 'UNPAID';
    case READY_TO_SHIP = 'READY_TO_SHIP';
    case PROCESSED = 'PROCESSED';
    case RETRY_SHIP = 'RETRY_SHIP';
    case SHIPPED = 'SHIPPED';
    case TO_CONFIRM_RECEIVE = 'TO_CONFIRM_RECEIVE';
    case IN_CANCEL = 'IN_CANCEL';
    case CANCELLED = 'CANCELLED';
    case TO_RETURN = 'TO_RETURN';
    case COMPLETED = 'COMPLETED';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
