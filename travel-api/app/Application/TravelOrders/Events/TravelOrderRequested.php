<?php

namespace App\Application\TravelOrders\Events;

use App\Models\TravelOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TravelOrderRequested
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly TravelOrder $travelOrder)
    {
    }
}
