<?php

namespace App\Application\TravelOrders\Listeners;

use App\Application\TravelOrders\Events\TravelOrderStatusUpdated;
use App\Application\TravelOrders\Ports\BrokerEventPublisherPort;
use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use Illuminate\Contracts\Queue\ShouldQueue;

class PublishTravelOrderStatusToBroker implements ShouldQueue
{
    public function __construct(private readonly BrokerEventPublisherPort $publisher)
    {
    }

    public function handle(TravelOrderStatusUpdated $event): void
    {
        $eventName = match ($event->travelOrder->status) {
            TravelOrderStatus::APPROVED->value => 'travel_order_approved',
            TravelOrderStatus::CANCELED->value => 'travel_order_canceled',
            default => 'travel_order_status_changed',
        };

        $this->publisher->publish($eventName, [
            'id' => $event->travelOrder->id,
            'user_id' => $event->travelOrder->user_id,
            'destination' => $event->travelOrder->destination,
            'status' => $event->travelOrder->status,
            'updated_at' => optional($event->travelOrder->updated_at)?->toISOString(),
        ]);
    }
}
