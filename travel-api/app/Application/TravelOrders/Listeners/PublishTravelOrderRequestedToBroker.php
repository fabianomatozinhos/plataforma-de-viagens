<?php

namespace App\Application\TravelOrders\Listeners;

use App\Application\TravelOrders\Events\TravelOrderRequested;
use App\Application\TravelOrders\Ports\BrokerEventPublisherPort;
use Illuminate\Contracts\Queue\ShouldQueue;

class PublishTravelOrderRequestedToBroker implements ShouldQueue
{
    public function __construct(private readonly BrokerEventPublisherPort $publisher)
    {
    }

    public function handle(TravelOrderRequested $event): void
    {
        $this->publisher->publish('travel_order_requested', [
            'id' => $event->travelOrder->id,
            'user_id' => $event->travelOrder->user_id,
            'destination' => $event->travelOrder->destination,
            'status' => $event->travelOrder->status,
            'departure_date' => optional($event->travelOrder->departure_date)->toDateString(),
            'return_date' => optional($event->travelOrder->return_date)->toDateString(),
            'created_at' => optional($event->travelOrder->created_at)?->toISOString(),
        ]);
    }
}
