<?php

namespace Tests\Feature;

use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class BrokerIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_api_create_flow_publishes_requested_event_to_broker(): void
    {
        config()->set('queue.default', 'sync');

        [$connection, $channel, $queueName] = $this->openEphemeralQueueForEvents([
            'travel_order_requested',
        ]);

        try {
            $user = User::factory()->create();

            $this->assertFalse((bool) $user->is_admin);

            $createResponse = $this->withToken(JWTAuth::fromUser($user))
                ->postJson('/api/travel-orders', [
                    'destination' => 'Recife',
                    'departure_date' => now()->addDays(5)->toDateString(),
                    'return_date' => now()->addDays(8)->toDateString(),
                ]);

            $createResponse->assertCreated();
            $createdOrderId = (string) TravelOrder::query()->where('user_id', $user->id)->latest()->value('id');

            $this->assertNotSame('', $createdOrderId);

            $requestedEvent = $this->waitForEvent($channel, $queueName, 'travel_order_requested');

            $this->assertSame('travel_order_requested', $requestedEvent['event'] ?? null);
            $this->assertSame($createdOrderId, $requestedEvent['payload']['id'] ?? null);
            $this->assertSame('Recife', $requestedEvent['payload']['destination'] ?? null);
        } finally {
            $channel->close();
            $connection->close();
        }
    }

    /**
     * @param array<int, string> $routingKeys
     * @return array{AMQPStreamConnection, \PhpAmqpLib\Channel\AMQPChannel, string}
     */
    private function openEphemeralQueueForEvents(array $routingKeys): array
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

        [$queueName] = $channel->queue_declare('', false, false, true, true);

        foreach ($routingKeys as $routingKey) {
            $channel->queue_bind($queueName, $exchange, $routingKey);
        }

        return [$connection, $channel, $queueName];
    }

    /**
     * @return array<string, mixed>
     */
    private function waitForEvent(\PhpAmqpLib\Channel\AMQPChannel $channel, string $queueName, string $expectedEvent): array
    {
        $attempts = 20;

        while ($attempts-- > 0) {
            /** @var AMQPMessage|null $message */
            $message = $channel->basic_get($queueName, true);

            if ($message) {
                $data = json_decode($message->getBody(), true);

                if (($data['event'] ?? null) === $expectedEvent) {
                    return $data;
                }
            }

            usleep(100000);
        }

        $this->fail('Evento esperado nao recebido no broker: '.$expectedEvent);
    }
}
