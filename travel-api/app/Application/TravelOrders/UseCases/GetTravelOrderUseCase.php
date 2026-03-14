<?php

namespace App\Application\TravelOrders\UseCases;

use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Domain\TravelOrders\Exceptions\TravelOrderDomainException;
use App\Models\TravelOrder;
use App\Models\User;

readonly class GetTravelOrderUseCase
{
    public function __construct(private TravelOrderRepositoryPort $repository)
    {
    }

    public function execute(User $actor, string $travelOrderId): TravelOrder
    {
        $travelOrder = $this->repository->findById($travelOrderId);

        if (! $travelOrder) {
            throw TravelOrderDomainException::notFound('Pedido de viagem nao encontrado.');
        }

        if (! $actor->is_admin && $travelOrder->user_id !== $actor->id) {
            throw TravelOrderDomainException::forbidden('Voce nao tem permissao para visualizar este pedido.');
        }

        return $travelOrder;
    }
}
