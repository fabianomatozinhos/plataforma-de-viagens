<?php

namespace App\Application\TravelOrders\UseCases;

use App\Application\TravelOrders\DTO\CreateTravelOrderData;
use App\Application\TravelOrders\Events\TravelOrderRequested;
use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Contracts\Events\Dispatcher;

readonly class CreateTravelOrderUseCase
{
    public function __construct(
        private TravelOrderRepositoryPort $repository,
        private Dispatcher $events,
    ) {
    }

    public function execute(User $actor, CreateTravelOrderData $data): TravelOrder
    {
        $travelOrder = $this->repository->createForUser($actor, $data);

        $this->events->dispatch(new TravelOrderRequested($travelOrder));

        return $travelOrder;
    }
}
