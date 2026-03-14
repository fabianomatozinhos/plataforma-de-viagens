<?php

namespace Tests\Unit;

use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_hashes_password_and_exposes_jwt_data(): void
    {
        $user = User::factory()->create([
            'password' => 'secret123',
        ]);

        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame($user->id, $user->getJWTIdentifier());
        $this->assertSame([], $user->getJWTCustomClaims());
    }

    public function test_user_travel_orders_relation_returns_owned_orders(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownedOrder = TravelOrder::factory()->create([
            'user_id' => $user->id,
            'requester_name' => $user->name,
        ]);

        TravelOrder::factory()->create([
            'user_id' => $otherUser->id,
            'requester_name' => $otherUser->name,
        ]);

        $orders = $user->travelOrders;

        $this->assertCount(1, $orders);
        $this->assertTrue($orders->first()->is($ownedOrder));
    }
}
