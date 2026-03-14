<?php

namespace App\Domain\TravelOrders\Enums;

enum TravelOrderStatus: string
{
    case REQUESTED = 'solicitado';
    case APPROVED = 'aprovado';
    case CANCELED = 'cancelado';

    /**
     * @return array<int, string>
     */
    public static function manageableValues(): array
    {
        return [
            self::APPROVED->value,
            self::CANCELED->value,
        ];
    }
}
