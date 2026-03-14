<?php

namespace Tests\Unit;

use App\Application\TravelOrders\Events\TravelOrderRequested;
use App\Application\TravelOrders\Events\TravelOrderStatusUpdated;
use App\Application\TravelOrders\Listeners\PublishTravelOrderRequestedToBroker;
use App\Application\TravelOrders\Listeners\PublishTravelOrderStatusToBroker;
use App\Application\TravelOrders\Ports\BrokerEventPublisherPort;
use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use App\Models\TravelOrder;
use App\Models\User;
use Mockery;
use Tests\TestCase;

class PublishTravelOrderEventsToBrokerTest extends TestCase
{
    public function test_requested_listener_publishes_requested_event(): void
    {
        $publisher = Mockery::mock(BrokerEventPublisherPort::class);
        $listener = new PublishTravelOrderRequestedToBroker($publisher);

        $order = TravelOrder::factory()->make([
            'id' => '11111111-1111-1111-1111-111111111111',
            'user_id' => '22222222-2222-2222-2222-222222222222',
            'status' => TravelOrderStatus::REQUESTED->value,
        ]);

        $publisher->shouldReceive('publish')
            ->once()
            ->with('travel_order_requested', Mockery::type('array'));

        $listener->handle(new TravelOrderRequested($order));
    }

    public function test_status_listener_publishes_approved_event(): void
    {
        $publisher = Mockery::mock(BrokerEventPublisherPort::class);
        $listener = new PublishTravelOrderStatusToBroker($publisher);

        $recipient = User::factory()->make();
        $order = TravelOrder::factory()->make([
            'status' => TravelOrderStatus::APPROVED->value,
        ]);

        $publisher->shouldReceive('publish')
            ->once()
            ->with('travel_order_approved', Mockery::type('array'));

        $listener->handle(new TravelOrderStatusUpdated($recipient, $order));
    }

    public function test_status_listener_publishes_canceled_event(): void
    {
        $publisher = Mockery::mock(BrokerEventPublisherPort::class);
        $listener = new PublishTravelOrderStatusToBroker($publisher);

        $recipient = User::factory()->make();
        $order = TravelOrder::factory()->make([
            'status' => TravelOrderStatus::CANCELED->value,
        ]);

        $publisher->shouldReceive('publish')
            ->once()
            ->with('travel_order_canceled', Mockery::type('array'));

        $listener->handle(new TravelOrderStatusUpdated($recipient, $order));
    }

    public function test_status_listener_publishes_generic_event_for_non_terminal_status(): void
    {
        $publisher = Mockery::mock(BrokerEventPublisherPort::class);
        $listener = new PublishTravelOrderStatusToBroker($publisher);

        $recipient = User::factory()->make();
        $order = TravelOrder::factory()->make([
            'status' => TravelOrderStatus::REQUESTED->value,
        ]);

        $publisher->shouldReceive('publish')
            ->once()
            ->with('travel_order_status_changed', Mockery::type('array'));

        $listener->handle(new TravelOrderStatusUpdated($recipient, $order));
    }
}
