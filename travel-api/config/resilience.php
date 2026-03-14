<?php

return [
    'http' => [
        'timeout_seconds' => (int) env('HTTP_CLIENT_TIMEOUT_SECONDS', 5),
        'connect_timeout_seconds' => (int) env('HTTP_CLIENT_CONNECT_TIMEOUT_SECONDS', 2),
        'retries' => (int) env('HTTP_CLIENT_RETRIES', 2),
        'retry_sleep_ms' => (int) env('HTTP_CLIENT_RETRY_SLEEP_MS', 200),
        'circuit_failure_threshold' => (int) env('HTTP_CIRCUIT_FAILURE_THRESHOLD', 3),
        'circuit_cooldown_seconds' => (int) env('HTTP_CIRCUIT_COOLDOWN_SECONDS', 30),
    ],
];
