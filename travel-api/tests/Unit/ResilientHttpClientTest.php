<?php

namespace Tests\Unit;

use App\Infrastructure\Http\Exceptions\CircuitOpenException;
use App\Infrastructure\Http\ResilientHttpClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResilientHttpClientTest extends TestCase
{
    public function test_retries_on_server_error_and_returns_successful_response(): void
    {
        config()->set('resilience.http.retries', 1);
        config()->set('resilience.http.retry_sleep_ms', 0);

        Http::fakeSequence()
            ->push(['message' => 'erro temporario'], 500)
            ->push(['message' => 'ok'], 200);

        $client = app(ResilientHttpClient::class);
        $response = $client->request('payments', 'GET', 'https://example.test/status');

        $this->assertTrue($response->ok());
    }

    public function test_opens_circuit_after_threshold_and_blocks_next_request(): void
    {
        config()->set('resilience.http.retries', 0);
        config()->set('resilience.http.retry_sleep_ms', 0);
        config()->set('resilience.http.circuit_failure_threshold', 1);
        config()->set('resilience.http.circuit_cooldown_seconds', 30);

        Http::fake([
            '*' => Http::response(['message' => 'erro'], 500),
        ]);

        $client = app(ResilientHttpClient::class);

        $client->request('inventory', 'GET', 'https://example.test/fail');

        $this->expectException(CircuitOpenException::class);
        $this->expectExceptionMessage('Circuito aberto para o servico [inventory].');

        $client->request('inventory', 'GET', 'https://example.test/fail-again');
    }

    public function test_throws_connection_exception_after_retry_exhaustion(): void
    {
        config()->set('resilience.http.retries', 1);
        config()->set('resilience.http.retry_sleep_ms', 0);
        config()->set('resilience.http.circuit_failure_threshold', 10);

        Http::fake(function (): never {
            throw new ConnectionException('falha de conexao');
        });

        $client = app(ResilientHttpClient::class);

        $this->expectException(ConnectionException::class);

        $client->request('payments', 'GET', 'https://example.test/unreachable');
    }

    public function test_sends_custom_headers_from_options(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'ok'], 200),
        ]);

        $client = app(ResilientHttpClient::class);

        $response = $client->request('payments', 'GET', 'https://example.test/headers', [
            'headers' => [
                'X-Correlation-Id' => 'cid-123',
            ],
        ]);

        $this->assertTrue($response->ok());

        Http::assertSent(function ($request): bool {
            return $request->hasHeader('X-Correlation-Id', 'cid-123');
        });
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
