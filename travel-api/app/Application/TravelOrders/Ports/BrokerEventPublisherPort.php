<?php

namespace App\Application\TravelOrders\Ports;

interface BrokerEventPublisherPort
{
    /**
     * @param array<string, mixed> $payload
     */
    public function publish(string $eventName, array $payload): void;
}
