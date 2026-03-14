<?php

namespace App\Application\TravelOrders\Ports;

use App\Application\TravelOrders\DTO\CreateTravelOrderData;
use App\Application\TravelOrders\DTO\FilterTravelOrdersData;
use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Support\Collection;

interface TravelOrderRepositoryPort
{
    /**
     * @return Collection<int, TravelOrder>
     */
    public function listByActor(User $actor, FilterTravelOrdersData $filters): Collection;

    public function createForUser(User $user, CreateTravelOrderData $data): TravelOrder;

    public function findById(string $travelOrderId): ?TravelOrder;

    public function updateStatus(TravelOrder $travelOrder, TravelOrderStatus $status): TravelOrder;

    /**
     * @return Collection<int, mixed>
     */
    public function listNotifications(User $user): Collection;
}
