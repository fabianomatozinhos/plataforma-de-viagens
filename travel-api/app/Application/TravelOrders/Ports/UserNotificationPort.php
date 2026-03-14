<?php

namespace App\Application\TravelOrders\Ports;

use App\Models\TravelOrder;
use App\Models\User;

interface UserNotificationPort
{
    public function notifyTravelOrderStatusChanged(User $recipient, TravelOrder $travelOrder): void;
}
