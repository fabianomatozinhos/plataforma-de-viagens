<?php

namespace App\Notifications;

use App\Models\TravelOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TravelOrderStatusChanged extends Notification
{
    use Queueable;

    public function __construct(private readonly TravelOrder $travelOrder) {}

    /**
     * Retorna os canais de entrega da notificacao.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Retorna a representacao da notificacao em array.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $referenceCode = $this->travelOrder->reference_code ?? $this->travelOrder->id;

        return [
            'travel_order_id' => $this->travelOrder->id,
            'travel_order_reference_code' => $referenceCode,
            'status' => $this->travelOrder->status,
            'message' => sprintf(
                'Seu pedido #%s para %s foi %s.',
                $referenceCode,
                $this->travelOrder->destination,
                $this->travelOrder->status
            ),
        ];
    }
}
