<?php

namespace App\Infrastructure\Persistence;

use App\Application\TravelOrders\DTO\CreateTravelOrderData;
use App\Application\TravelOrders\DTO\FilterTravelOrdersData;
use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Support\Collection;

class EloquentTravelOrderRepository implements TravelOrderRepositoryPort
{
    public function listByActor(User $actor, FilterTravelOrdersData $filters): Collection
    {
        $query = TravelOrder::query()->with('user:id,name,email');

        if (! $actor->is_admin) {
            $query->where('user_id', $actor->id);
        }

        if ($filters->status) {
            $query->where('status', $filters->status);
        }

        if ($filters->destination) {
            $query->where('destination', 'like', '%'.$filters->destination.'%');
        }

        if ($filters->createdFrom) {
            $query->whereDate('created_at', '>=', $filters->createdFrom);
        }

        if ($filters->createdTo) {
            $query->whereDate('created_at', '<=', $filters->createdTo);
        }

        if ($filters->travelFrom) {
            $query->whereDate('departure_date', '>=', $filters->travelFrom);
        }

        if ($filters->travelTo) {
            $query->whereDate('return_date', '<=', $filters->travelTo);
        }

        return $query->latest()->get();
    }

    public function createForUser(User $user, CreateTravelOrderData $data): TravelOrder
    {
        return TravelOrder::query()->create([
            'requester_name' => $user->name,
            'destination' => $data->destination,
            'departure_date' => $data->departureDate,
            'return_date' => $data->returnDate,
            'status' => TravelOrderStatus::REQUESTED->value,
            'user_id' => $user->id,
        ]);
    }

    public function findById(string $travelOrderId): ?TravelOrder
    {
        return TravelOrder::query()
            ->with('user:id,name,email')
            ->find($travelOrderId);
    }

    public function updateStatus(TravelOrder $travelOrder, TravelOrderStatus $status): TravelOrder
    {
        $travelOrder->update([
            'status' => $status->value,
        ]);

        return $travelOrder->fresh(['user:id,name,email']);
    }

    public function listNotifications(User $user): Collection
    {
        return $user->notifications()->latest()->get();
    }
}
