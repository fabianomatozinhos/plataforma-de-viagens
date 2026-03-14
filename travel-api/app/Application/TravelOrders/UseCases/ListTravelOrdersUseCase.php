<?php

namespace App\Application\TravelOrders\UseCases;

use App\Application\TravelOrders\DTO\FilterTravelOrdersData;
use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Models\User;
use Illuminate\Support\Collection;

readonly class ListTravelOrdersUseCase
{
    public function __construct(private TravelOrderRepositoryPort $repository)
    {
    }

    /**
     * @return Collection<int, mixed>
     */
    public function execute(User $actor, FilterTravelOrdersData $filters): Collection
    {
        return $this->repository->listByActor($actor, $filters);
    }
}
