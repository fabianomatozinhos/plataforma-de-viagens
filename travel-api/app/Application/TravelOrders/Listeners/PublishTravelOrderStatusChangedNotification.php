<?php

namespace App\Application\TravelOrders\Listeners;

use App\Application\TravelOrders\Events\TravelOrderStatusUpdated;
use App\Application\TravelOrders\Ports\UserNotificationPort;

class PublishTravelOrderStatusChangedNotification
{
    public function __construct(private readonly UserNotificationPort $notifier)
    {
    }

    public function handle(TravelOrderStatusUpdated $event): void
    {
        $this->notifier->notifyTravelOrderStatusChanged($event->recipient, $event->travelOrder);
    }
}
