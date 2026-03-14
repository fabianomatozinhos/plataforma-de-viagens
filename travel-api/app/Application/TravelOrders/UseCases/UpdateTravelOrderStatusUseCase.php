<?php

namespace App\Application\TravelOrders\UseCases;

use App\Application\TravelOrders\DTO\UpdateTravelOrderStatusData;
use App\Application\TravelOrders\Events\TravelOrderStatusUpdated;
use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use App\Domain\TravelOrders\Exceptions\TravelOrderDomainException;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Contracts\Events\Dispatcher;

readonly class UpdateTravelOrderStatusUseCase
{
    public function __construct(
        private TravelOrderRepositoryPort $repository,
        private Dispatcher $events,
    ) {
    }

    public function execute(User $actor, string $travelOrderId, UpdateTravelOrderStatusData $data): TravelOrder
    {
        $travelOrder = $this->repository->findById($travelOrderId);

        if (! $travelOrder) {
            throw TravelOrderDomainException::notFound('Pedido de viagem nao encontrado.');
        }

        if (! $actor->is_admin) {
            throw TravelOrderDomainException::forbidden('Apenas administradores podem atualizar status.');
        }

        if ($travelOrder->user_id === $actor->id) {
            throw TravelOrderDomainException::forbidden('O solicitante do pedido nao pode alterar o proprio status.');
        }

        if (
            $travelOrder->status === TravelOrderStatus::APPROVED->value
            && $data->status === TravelOrderStatus::CANCELED
        ) {
            throw TravelOrderDomainException::unprocessable('Nao e permitido cancelar pedido apos aprovacao.');
        }

        $updated = $this->repository->updateStatus($travelOrder, $data->status);

        $this->events->dispatch(new TravelOrderStatusUpdated($updated->user, $updated));

        return $updated;
    }
}
