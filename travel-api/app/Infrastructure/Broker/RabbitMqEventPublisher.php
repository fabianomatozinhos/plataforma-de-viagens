<?php

namespace App\Infrastructure\Broker;

use App\Application\TravelOrders\Ports\BrokerEventPublisherPort;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMqEventPublisher implements BrokerEventPublisherPort
{
    /**
     * @param array<string, mixed> $payload
     */
    public function publish(string $eventName, array $payload): void
    {
        $connection = new AMQPStreamConnection(
            (string) config('broker.rabbitmq.host'),
            (int) config('broker.rabbitmq.port'),
            (string) config('broker.rabbitmq.user'),
            (string) config('broker.rabbitmq.password'),
            (string) config('broker.rabbitmq.vhost'),
        );

        $channel = $connection->channel();
        $exchange = (string) config('broker.rabbitmq.exchange', 'travel.events');

        $channel->exchange_declare($exchange, 'topic', false, true, false);

        $message = new AMQPMessage(
            json_encode([
                'event' => $eventName,
                'payload' => $payload,
                'occurred_at' => now()->toISOString(),
            ], JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ]
        );

        $channel->basic_publish($message, $exchange, $eventName);

        $channel->close();
        $connection->close();
    }
}
