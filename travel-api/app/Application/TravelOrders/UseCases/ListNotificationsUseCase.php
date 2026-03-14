<?php

namespace App\Application\TravelOrders\UseCases;

use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Models\User;
use Illuminate\Support\Collection;

readonly class ListNotificationsUseCase
{
    public function __construct(private TravelOrderRepositoryPort $repository)
    {
    }

    /**
     * @return Collection<int, mixed>
     */
    public function execute(User $actor): Collection
    {
        return $this->repository->listNotifications($actor);
    }
}
