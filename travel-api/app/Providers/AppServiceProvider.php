<?php

namespace App\Providers;

use App\Application\TravelOrders\Events\TravelOrderStatusUpdated;
use App\Application\TravelOrders\Events\TravelOrderRequested;
use App\Application\TravelOrders\Listeners\PublishTravelOrderRequestedToBroker;
use App\Application\TravelOrders\Listeners\PublishTravelOrderStatusChangedNotification;
use App\Application\TravelOrders\Listeners\PublishTravelOrderStatusToBroker;
use App\Application\TravelOrders\Ports\BrokerEventPublisherPort;
use App\Application\Auth\Ports\AuthUserRepositoryPort;
use App\Application\Auth\Ports\JwtAuthPort;
use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Application\TravelOrders\Ports\UserNotificationPort;
use App\Infrastructure\Auth\JwtAuthAdapter;
use App\Infrastructure\Broker\RabbitMqEventPublisher;
use App\Infrastructure\Http\ResilientHttpClient;
use App\Infrastructure\Notifications\DatabaseUserNotifier;
use App\Infrastructure\Persistence\Auth\EloquentAuthUserRepository;
use App\Infrastructure\Persistence\EloquentTravelOrderRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthUserRepositoryPort::class, EloquentAuthUserRepository::class);
        $this->app->bind(JwtAuthPort::class, JwtAuthAdapter::class);
        $this->app->bind(TravelOrderRepositoryPort::class, EloquentTravelOrderRepository::class);
        $this->app->bind(UserNotificationPort::class, DatabaseUserNotifier::class);
        $this->app->bind(BrokerEventPublisherPort::class, RabbitMqEventPublisher::class);
        $this->app->singleton(ResilientHttpClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(
            TravelOrderStatusUpdated::class,
            PublishTravelOrderStatusChangedNotification::class,
        );

        Event::listen(
            TravelOrderStatusUpdated::class,
            PublishTravelOrderStatusToBroker::class,
        );

        Event::listen(
            TravelOrderRequested::class,
            PublishTravelOrderRequestedToBroker::class,
        );
    }
}
