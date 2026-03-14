<?php

namespace App\Infrastructure\Notifications;

use App\Application\TravelOrders\Ports\UserNotificationPort;
use App\Models\TravelOrder;
use App\Models\User;
use App\Notifications\TravelOrderStatusChanged;

class DatabaseUserNotifier implements UserNotificationPort
{
    public function notifyTravelOrderStatusChanged(User $recipient, TravelOrder $travelOrder): void
    {
        $recipient->notify(new TravelOrderStatusChanged($travelOrder));
    }
}
