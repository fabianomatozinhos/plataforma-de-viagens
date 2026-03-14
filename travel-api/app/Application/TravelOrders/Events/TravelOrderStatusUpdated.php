<?php

namespace App\Application\TravelOrders\Events;

use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TravelOrderStatusUpdated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly User $recipient,
        public readonly TravelOrder $travelOrder,
    ) {
    }
}
