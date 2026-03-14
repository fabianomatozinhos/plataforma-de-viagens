<?php

namespace App\Application\TravelOrders\DTO;

use App\Domain\TravelOrders\Enums\TravelOrderStatus;

readonly class UpdateTravelOrderStatusData
{
    public function __construct(public TravelOrderStatus $status)
    {
    }

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            status: TravelOrderStatus::from((string) $validated['status'])
        );
    }
}
