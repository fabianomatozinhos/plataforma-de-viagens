<?php

return [
    'driver' => env('BROKER_DRIVER', 'rabbitmq'),

    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', '127.0.0.1'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'vhost' => env('RABBITMQ_VHOST', '/'),
        'exchange' => env('RABBITMQ_EXCHANGE', 'travel.events'),
        'queue' => env('RABBITMQ_QUEUE', 'travel.events.queue'),
        'routing_key' => env('RABBITMQ_ROUTING_KEY', 'travel_order.#'),
    ],
];
