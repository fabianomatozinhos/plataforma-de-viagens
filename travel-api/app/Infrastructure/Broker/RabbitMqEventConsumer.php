<?php

namespace App\Infrastructure\Broker;

use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMqEventConsumer
{
    public function consume(int $limit = 0): void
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
        $queue = (string) config('broker.rabbitmq.queue', 'travel.events.queue');
        $routingKey = (string) config('broker.rabbitmq.routing_key', 'travel_order.#');

        $channel->exchange_declare($exchange, 'topic', false, true, false);
        $channel->queue_declare($queue, false, true, false, false);
        $channel->queue_bind($queue, $exchange, $routingKey);

        $processed = 0;

        $channel->basic_consume(
            queue: $queue,
            consumer_tag: '',
            no_local: false,
            no_ack: false,
            exclusive: false,
            nowait: false,
            callback: function (AMQPMessage $message) use (&$processed, $limit, $channel): void {
                $payload = json_decode($message->getBody(), true);

                Log::info('Evento recebido do broker.', [
                    'event' => $payload['event'] ?? null,
                    'payload' => $payload['payload'] ?? null,
                ]);

                $message->ack();
                $processed++;

                if ($limit > 0 && $processed >= $limit) {
                    $channel->basic_cancel($message->getConsumerTag());
                }
            }
        );

        while ($channel->is_consuming()) {
            $channel->wait();
        }

        $channel->close();
        $connection->close();
    }
}
