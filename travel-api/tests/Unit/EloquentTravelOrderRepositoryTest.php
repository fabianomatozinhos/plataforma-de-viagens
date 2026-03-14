<?php

namespace Tests\Unit;

use App\Application\TravelOrders\DTO\CreateTravelOrderData;
use App\Application\TravelOrders\DTO\FilterTravelOrdersData;
use App\Infrastructure\Persistence\EloquentTravelOrderRepository;
use App\Models\TravelOrder;
use App\Models\User;
use App\Notifications\TravelOrderStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentTravelOrderRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private const DESTINATION = 'Lisboa Centro';

    private const DEPARTURE_DATE = '2026-04-15';

    private const RETURN_DATE = '2026-04-20';

    private const MATCH_CREATED_AT = '2026-03-10 10:00:00';

    public function test_list_by_actor_applies_all_filters_and_returns_latest_first(): void
    {
        $repository = app(EloquentTravelOrderRepository::class);
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create(['name' => 'Fabiano']);

        $expected = TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => self::DESTINATION,
            'status' => TravelOrder::STATUS_APPROVED,
            'departure_date' => self::DEPARTURE_DATE,
            'return_date' => self::RETURN_DATE,
            'created_at' => self::MATCH_CREATED_AT,
            'updated_at' => self::MATCH_CREATED_AT,
        ]);

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => 'Porto',
            'status' => TravelOrder::STATUS_APPROVED,
            'departure_date' => self::DEPARTURE_DATE,
            'return_date' => self::RETURN_DATE,
            'created_at' => '2026-03-09 10:00:00',
            'updated_at' => '2026-03-09 10:00:00',
        ]);

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => self::DESTINATION,
            'status' => TravelOrder::STATUS_REQUESTED,
            'departure_date' => self::DEPARTURE_DATE,
            'return_date' => self::RETURN_DATE,
            'created_at' => '2026-03-11 10:00:00',
            'updated_at' => '2026-03-11 10:00:00',
        ]);

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => self::DESTINATION,
            'status' => TravelOrder::STATUS_APPROVED,
            'departure_date' => '2026-04-10',
            'return_date' => self::RETURN_DATE,
            'created_at' => self::MATCH_CREATED_AT,
            'updated_at' => self::MATCH_CREATED_AT,
        ]);

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => self::DESTINATION,
            'status' => TravelOrder::STATUS_APPROVED,
            'departure_date' => self::DEPARTURE_DATE,
            'return_date' => '2026-04-25',
            'created_at' => self::MATCH_CREATED_AT,
            'updated_at' => self::MATCH_CREATED_AT,
        ]);

        TravelOrder::factory()->create([
            'user_id' => $owner->id,
            'requester_name' => $owner->name,
            'destination' => self::DESTINATION,
            'status' => TravelOrder::STATUS_APPROVED,
            'departure_date' => self::DEPARTURE_DATE,
            'return_date' => self::RETURN_DATE,
            'created_at' => '2026-03-01 10:00:00',
            'updated_at' => '2026-03-01 10:00:00',
        ]);

        $filters = new FilterTravelOrdersData(
            status: TravelOrder::STATUS_APPROVED,
            destination: 'Lisboa',
            createdFrom: '2026-03-05',
            createdTo: '2026-03-15',
            travelFrom: '2026-04-12',
            travelTo: '2026-04-21',
        );

        $orders = $repository->listByActor($admin, $filters);

        $this->assertCount(1, $orders);
        $this->assertTrue($orders->first()->is($expected));
        $this->assertTrue($orders->first()->relationLoaded('user'));
    }

    public function test_create_find_update_and_list_notifications_work_together(): void
    {
        $repository = app(EloquentTravelOrderRepository::class);
        $user = User::factory()->create(['name' => 'Fabiano']);

        $created = $repository->createForUser(
            $user,
            CreateTravelOrderData::fromValidated([
                'destination' => 'Recife',
                'departure_date' => '2026-05-10',
                'return_date' => '2026-05-15',
            ])
        );

        $this->assertSame('Fabiano', $created->requester_name);
        $this->assertSame(TravelOrder::STATUS_REQUESTED, $created->status);

        $found = $repository->findById($created->id);

        $this->assertNotNull($found);
        $this->assertTrue($found->relationLoaded('user'));
        $this->assertSame($user->email, $found->user->email);

        $updated = $repository->updateStatus($created, \App\Domain\TravelOrders\Enums\TravelOrderStatus::APPROVED);

        $this->assertSame(TravelOrder::STATUS_APPROVED, $updated->status);
        $this->assertTrue($updated->relationLoaded('user'));

        $user->notify(new TravelOrderStatusChanged($updated));
        $user->notify(new TravelOrderStatusChanged($updated));

        $notifications = $repository->listNotifications($user);

        $this->assertCount(2, $notifications);
        $this->assertTrue($notifications->first()->created_at->greaterThanOrEqualTo($notifications->last()->created_at));
    }
}
