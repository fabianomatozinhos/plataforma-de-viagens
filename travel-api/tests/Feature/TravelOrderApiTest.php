<?php

namespace Tests\Feature;

use App\Models\TravelOrder;
use App\Models\User;
use App\Notifications\TravelOrderStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class TravelOrderApiTest extends TestCase
{
    use RefreshDatabase;

    private const MISSING_UUID = '00000000-0000-0000-0000-000000000000';

    public function test_regular_user_lists_only_own_orders(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        TravelOrder::factory()->count(2)->create(['user_id' => $user->id, 'requester_name' => $user->name]);
        TravelOrder::factory()->count(3)->create(['user_id' => $otherUser->id, 'requester_name' => $otherUser->name]);

        $response = $this->withToken($this->tokenFor($user))
            ->getJson('/api/travel-orders');

        $response->assertOk();
        $this->assertCount(2, $response->json());
    }

    public function test_admin_can_filter_orders_by_status_and_destination(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => 'Lisboa',
            'status' => TravelOrder::STATUS_APPROVED,
        ]);

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => 'Porto',
            'status' => TravelOrder::STATUS_REQUESTED,
        ]);

        $response = $this->withToken(JWTAuth::fromUser($admin))
            ->getJson('/api/travel-orders?status='.TravelOrder::STATUS_APPROVED.'&destination=Lisboa');

        $response->assertOk();
        $this->assertCount(1, $response->json());
        $response->assertJsonFragment([
            'destination' => 'Lisboa',
            'status' => TravelOrder::STATUS_APPROVED,
        ]);
    }

    public function test_user_can_create_travel_order_with_default_status(): void
    {
        $user = User::factory()->create();

        $response = $this->withToken($this->tokenFor($user))
            ->postJson('/api/travel-orders', [
                'destination' => 'Lisboa',
                'departure_date' => now()->addDays(5)->toDateString(),
                'return_date' => now()->addDays(8)->toDateString(),
            ]);

        $response
            ->assertCreated()
            ->assertJsonFragment([
                'status' => TravelOrder::STATUS_REQUESTED,
                'destination' => 'Lisboa',
                'requester_name' => $user->name,
            ]);
    }

    public function test_non_admin_cannot_update_status(): void
    {
        $user = User::factory()->create();
        $order = TravelOrder::factory()->create();

        $response = $this->withToken($this->tokenFor($user))
            ->patchJson('/api/travel-orders/'.$order->id.'/status', [
                'status' => TravelOrder::STATUS_APPROVED,
            ]);

        $response->assertForbidden();
    }

    public function test_owner_can_view_own_order(): void
    {
        $user = User::factory()->create();
        $order = TravelOrder::factory()->create([
            'user_id' => $user->id,
            'requester_name' => $user->name,
        ]);

        $response = $this->withToken($this->tokenFor($user))
            ->getJson('/api/travel-orders/'.$order->id);

        $response
            ->assertOk()
            ->assertJsonFragment([
                'id' => $order->id,
                'destination' => $order->destination,
            ]);
    }

    public function test_admin_can_view_any_order(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $order = TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->getJson('/api/travel-orders/'.$order->id);

        $response->assertOk();
    }

    public function test_user_cannot_view_order_from_another_user(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();
        $order = TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
        ]);

        $response = $this->withToken($this->tokenFor($user))
            ->getJson('/api/travel-orders/'.$order->id);

        $response->assertForbidden();
    }

    public function test_show_returns_not_found_for_missing_order(): void
    {
        $user = User::factory()->create();

        $response = $this->withToken($this->tokenFor($user))
            ->getJson('/api/travel-orders/'.self::MISSING_UUID);

        $response
            ->assertNotFound()
            ->assertJson([
                'message' => 'Pedido de viagem nao encontrado.',
            ]);
    }

    public function test_admin_cannot_update_own_order_status(): void
    {
        $admin = User::factory()->admin()->create();
        $order = TravelOrder::factory()->create([
            'user_id' => $admin->id,
            'requester_name' => $admin->name,
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson('/api/travel-orders/'.$order->id.'/status', [
                'status' => TravelOrder::STATUS_APPROVED,
            ]);

        $response->assertForbidden();
    }

    public function test_admin_can_approve_and_user_receives_notification(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $order = TravelOrder::factory()->create([
            'user_id' => $user->id,
            'requester_name' => $user->name,
            'status' => TravelOrder::STATUS_REQUESTED,
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson('/api/travel-orders/'.$order->id.'/status', [
                'status' => TravelOrder::STATUS_APPROVED,
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('travel_orders', [
            'id' => $order->id,
            'status' => TravelOrder::STATUS_APPROVED,
        ]);

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_update_status_returns_not_found_for_missing_order(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson('/api/travel-orders/'.self::MISSING_UUID.'/status', [
                'status' => TravelOrder::STATUS_APPROVED,
            ]);

        $response
            ->assertNotFound()
            ->assertJson([
                'message' => 'Pedido de viagem nao encontrado.',
            ]);
    }

    public function test_cannot_cancel_after_order_has_been_approved(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $order = TravelOrder::factory()->create([
            'user_id' => $user->id,
            'requester_name' => $user->name,
            'status' => TravelOrder::STATUS_APPROVED,
        ]);

        $response = $this->withToken($this->tokenFor($admin))
            ->patchJson('/api/travel-orders/'.$order->id.'/status', [
                'status' => TravelOrder::STATUS_CANCELED,
            ]);

        $response->assertStatus(422);
    }

    public function test_authenticated_user_can_list_notifications(): void
    {
        $user = User::factory()->create();

        $order = TravelOrder::factory()->create([
            'user_id' => $user->id,
            'requester_name' => $user->name,
            'status' => TravelOrder::STATUS_APPROVED,
        ]);

        $user->notify(new TravelOrderStatusChanged($order));

        $response = $this->withToken($this->tokenFor($user))
            ->getJson('/api/notifications');

        $response->assertOk();
        $this->assertCount(1, $response->json());
        $response->assertJsonFragment([
            'travel_order_id' => $order->id,
            'status' => TravelOrder::STATUS_APPROVED,
        ]);
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }
}
