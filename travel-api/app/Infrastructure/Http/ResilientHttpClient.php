<?php

namespace App\Infrastructure\Http;

use App\Infrastructure\Http\Exceptions\CircuitOpenException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ResilientHttpClient
{
    /**
     * @param array<string, mixed> $options
     */
    public function request(string $serviceName, string $method, string $url, array $options = []): Response
    {
        $this->guardCircuit($serviceName);

        $retries = max(0, (int) config('resilience.http.retries', 2));
        $sleepMs = max(0, (int) config('resilience.http.retry_sleep_ms', 200));

        $attempt = 0;
        do {
            try {
                $response = $this->buildRequest($options)->send($method, $url, $options);

                if ($response->serverError()) {
                    $this->registerFailure($serviceName);

                    if ($attempt < $retries) {
                        usleep($sleepMs * 1000);
                        $attempt++;
                        continue;
                    }
                } else {
                    $this->resetCircuit($serviceName);
                }

                return $response;
            } catch (ConnectionException $exception) {
                $this->registerFailure($serviceName);

                if ($attempt >= $retries) {
                    throw $exception;
                }

                usleep($sleepMs * 1000);
                $attempt++;
            }
        } while (true);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function buildRequest(array $options): PendingRequest
    {
        $request = Http::timeout((int) config('resilience.http.timeout_seconds', 5))
            ->connectTimeout((int) config('resilience.http.connect_timeout_seconds', 2));

        if (isset($options['headers']) && is_array($options['headers'])) {
            $request = $request->withHeaders($options['headers']);
        }

        return $request;
    }

    private function guardCircuit(string $serviceName): void
    {
        $openUntil = Cache::get($this->circuitOpenKey($serviceName));

        if (is_int($openUntil) && $openUntil > now()->timestamp) {
            throw new CircuitOpenException(sprintf('Circuito aberto para o servico [%s].', $serviceName));
        }
    }

    private function registerFailure(string $serviceName): void
    {
        $failureKey = $this->failureCountKey($serviceName);
        $threshold = max(1, (int) config('resilience.http.circuit_failure_threshold', 3));
        $cooldown = max(1, (int) config('resilience.http.circuit_cooldown_seconds', 30));

        $failures = (int) Cache::get($failureKey, 0) + 1;
        Cache::put($failureKey, $failures, now()->addSeconds($cooldown));

        if ($failures >= $threshold) {
            Cache::put($this->circuitOpenKey($serviceName), now()->timestamp + $cooldown, now()->addSeconds($cooldown));
            Cache::forget($failureKey);
        }
    }

    private function resetCircuit(string $serviceName): void
    {
        Cache::forget($this->failureCountKey($serviceName));
        Cache::forget($this->circuitOpenKey($serviceName));
    }

    private function failureCountKey(string $serviceName): string
    {
        return 'resilience:http:failures:'.$serviceName;
    }

    private function circuitOpenKey(string $serviceName): string
    {
        return 'resilience:http:open_until:'.$serviceName;
    }
}
