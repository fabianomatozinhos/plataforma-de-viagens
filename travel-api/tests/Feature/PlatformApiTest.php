<?php

namespace Tests\Feature;

use App\Application\TravelOrders\Listeners\PublishTravelOrderStatusToBroker;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class PlatformApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_liveness_health_endpoint_returns_alive_and_correlation_id_header(): void
    {
        $response = $this->getJson('/health/live');

        $response
            ->assertOk()
            ->assertJson([
                'status' => 'alive',
            ]);

        $this->assertNotEmpty($response->headers->get('X-Correlation-Id'));
    }

    public function test_correlation_id_header_is_preserved_when_client_sends_it(): void
    {
        $response = $this->withHeader('X-Correlation-Id', 'cid-test-001')
            ->getJson('/health/live');

        $response->assertOk();
        $this->assertSame('cid-test-001', $response->headers->get('X-Correlation-Id'));
    }

    public function test_readiness_health_endpoint_returns_ready(): void
    {
        $response = $this->getJson('/health/ready');

        $response
            ->assertOk()
            ->assertJson([
                'status' => 'ready',
                'database' => true,
            ]);
    }

    public function test_api_v1_routes_work_without_breaking_legacy_routes(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Usuario v1',
            'email' => 'v1@example.com',
            'password' => 'secret123',
        ]);

        $register
            ->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'email']]);

        $legacyLogin = $this->postJson('/api/auth/login', [
            'email' => 'v1@example.com',
            'password' => 'secret123',
        ]);

        $legacyLogin
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'email']]);
    }

    public function test_status_change_publishes_notification_via_queued_listener(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $order = TravelOrder::factory()->create([
            'user_id' => $user->id,
            'requester_name' => $user->name,
            'status' => TravelOrder::STATUS_REQUESTED,
        ]);

        $response = $this->withToken(JWTAuth::fromUser($admin))
            ->patchJson('/api/travel-orders/'.$order->id.'/status', [
                'status' => TravelOrder::STATUS_APPROVED,
            ]);

        $response->assertOk();

        Queue::assertPushed(CallQueuedListener::class, function (CallQueuedListener $job): bool {
            return $job->class === PublishTravelOrderStatusToBroker::class;
        });
    }
}
