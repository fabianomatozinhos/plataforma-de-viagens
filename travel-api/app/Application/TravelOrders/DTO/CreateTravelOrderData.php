<?php

namespace App\Application\TravelOrders\DTO;

readonly class CreateTravelOrderData
{
    public function __construct(
        public string $destination,
        public string $departureDate,
        public string $returnDate,
    ) {
    }

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            destination: (string) $validated['destination'],
            departureDate: (string) $validated['departure_date'],
            returnDate: (string) $validated['return_date'],
        );
    }
}
