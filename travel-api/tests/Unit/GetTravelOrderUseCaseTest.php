<?php

namespace Tests\Unit;

use App\Application\TravelOrders\Ports\TravelOrderRepositoryPort;
use App\Application\TravelOrders\UseCases\GetTravelOrderUseCase;
use App\Domain\TravelOrders\Exceptions\TravelOrderDomainException;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class GetTravelOrderUseCaseTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_returns_travel_order_when_actor_is_authorized(): void
    {
        $actor = (new User())->forceFill(['id' => 'user-uuid', 'is_admin' => false]);
        $order = (new TravelOrder())->forceFill(['id' => 'order-uuid', 'user_id' => 'user-uuid']);

        $repository = Mockery::mock(TravelOrderRepositoryPort::class);
        $repository->shouldReceive('findById')
            ->once()
            ->with('order-uuid')
            ->andReturn($order);

        $useCase = new GetTravelOrderUseCase($repository);

        self::assertSame($order, $useCase->execute($actor, 'order-uuid'));
    }

    public function test_throws_exception_when_travel_order_is_not_found(): void
    {
        $actor = (new User())->forceFill(['id' => 'user-uuid', 'is_admin' => true]);

        $repository = Mockery::mock(TravelOrderRepositoryPort::class);
        $repository->shouldReceive('findById')
            ->once()
            ->with('missing-uuid')
            ->andReturnNull();

        $useCase = new GetTravelOrderUseCase($repository);

        $this->expectException(TravelOrderDomainException::class);
        $this->expectExceptionMessage('Pedido de viagem nao encontrado.');

        $useCase->execute($actor, 'missing-uuid');
    }

    public function test_throws_exception_when_actor_has_no_permission_to_view_order(): void
    {
        $actor = (new User())->forceFill(['id' => 'user-uuid', 'is_admin' => false]);
        $order = (new TravelOrder())->forceFill(['id' => 'order-uuid', 'user_id' => 'other-user-uuid']);

        $repository = Mockery::mock(TravelOrderRepositoryPort::class);
        $repository->shouldReceive('findById')
            ->once()
            ->with('order-uuid')
            ->andReturn($order);

        $useCase = new GetTravelOrderUseCase($repository);

        $this->expectException(TravelOrderDomainException::class);
        $this->expectExceptionMessage('Voce nao tem permissao para visualizar este pedido.');

        $useCase->execute($actor, 'order-uuid');
    }
}
