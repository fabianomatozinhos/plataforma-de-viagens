<?php

namespace App\Application\TravelOrders\DTO;

use Illuminate\Http\Request;

readonly class FilterTravelOrdersData
{
    public function __construct(
        public ?string $status,
        public ?string $destination,
        public ?string $createdFrom,
        public ?string $createdTo,
        public ?string $travelFrom,
        public ?string $travelTo,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            status: $request->filled('status') ? (string) $request->input('status') : null,
            destination: $request->filled('destination') ? (string) $request->input('destination') : null,
            createdFrom: $request->filled('created_from') ? (string) $request->input('created_from') : null,
            createdTo: $request->filled('created_to') ? (string) $request->input('created_to') : null,
            travelFrom: $request->filled('travel_from') ? (string) $request->input('travel_from') : null,
            travelTo: $request->filled('travel_to') ? (string) $request->input('travel_to') : null,
        );
    }
}
