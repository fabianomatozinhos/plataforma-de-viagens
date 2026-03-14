<?php

namespace Tests\Unit;

use App\Infrastructure\Broker\RabbitMqEventConsumer;
use Illuminate\Support\Facades\Log;
use Mockery;
use PhpAmqpLib\Message\AMQPMessage;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunClassInSeparateProcess;
use Tests\TestCase;

#[RunClassInSeparateProcess]
#[PreserveGlobalState(false)]
class RabbitMqEventConsumerTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_consume_processes_message_and_stops_when_limit_is_reached(): void
    {
        config()->set('broker.rabbitmq.host', 'localhost');
        config()->set('broker.rabbitmq.port', 5672);
        config()->set('broker.rabbitmq.user', 'guest');
        config()->set('broker.rabbitmq.password', 'guest');
        config()->set('broker.rabbitmq.vhost', '/');
        config()->set('broker.rabbitmq.exchange', 'travel.events');
        config()->set('broker.rabbitmq.queue', 'travel.events.queue');
        config()->set('broker.rabbitmq.routing_key', 'travel_order.#');

        Log::spy();

        $channel = Mockery::mock();
        $connection = Mockery::mock('overload:PhpAmqpLib\Connection\AMQPStreamConnection');

        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('close')->once();

        $channel->shouldReceive('exchange_declare')->once();
        $channel->shouldReceive('queue_declare')->once();
        $channel->shouldReceive('queue_bind')->once();
        $channel->shouldReceive('basic_cancel')->once()->with('consumer-tag-1');
        $channel->shouldReceive('is_consuming')->once()->andReturn(false);
        $channel->shouldReceive('close')->once();

        $channel->shouldReceive('basic_consume')
            ->once()
            ->withAnyArgs()
            ->andReturnUsing(function (...$args): void {
                $callback = $args['callback'] ?? end($args);

                $message = Mockery::mock(AMQPMessage::class);
                $message->shouldReceive('getBody')->once()->andReturn(json_encode([
                    'event' => 'travel_order_requested',
                    'payload' => ['id' => 'abc-123'],
                ]));
                $message->shouldReceive('ack')->once();
                $message->shouldReceive('getConsumerTag')->once()->andReturn('consumer-tag-1');

                $callback($message);
            });

        $consumer = app(RabbitMqEventConsumer::class);

        $consumer->consume(limit: 1);

        Log::shouldHaveReceived('info')->once();
        $this->assertTrue(true);
    }

    public function test_consume_waits_while_channel_is_consuming(): void
    {
        config()->set('broker.rabbitmq.host', 'localhost');
        config()->set('broker.rabbitmq.port', 5672);
        config()->set('broker.rabbitmq.user', 'guest');
        config()->set('broker.rabbitmq.password', 'guest');
        config()->set('broker.rabbitmq.vhost', '/');

        $channel = Mockery::mock();
        $connection = Mockery::mock('overload:PhpAmqpLib\Connection\AMQPStreamConnection');

        $connection->shouldReceive('channel')->once()->andReturn($channel);
        $connection->shouldReceive('close')->once();

        $channel->shouldReceive('exchange_declare')->once();
        $channel->shouldReceive('queue_declare')->once();
        $channel->shouldReceive('queue_bind')->once();
        $channel->shouldReceive('basic_consume')->once()->withAnyArgs();
        $channel->shouldReceive('is_consuming')->times(2)->andReturn(true, false);
        $channel->shouldReceive('wait')->once();
        $channel->shouldReceive('close')->once();

        $consumer = app(RabbitMqEventConsumer::class);

        $consumer->consume();

        $this->assertTrue(true);
    }
}
