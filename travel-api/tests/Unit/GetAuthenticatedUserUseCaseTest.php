<?php

namespace Tests\Unit;

use App\Application\Auth\Ports\JwtAuthPort;
use App\Application\Auth\UseCases\GetAuthenticatedUserUseCase;
use App\Domain\Auth\Exceptions\AuthDomainException;
use App\Models\User;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class GetAuthenticatedUserUseCaseTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_returns_authenticated_user_when_available(): void
    {
        $user = new User([
            'name' => 'Admin',
            'email' => 'admin@empresa.com',
        ]);

        $jwt = Mockery::mock(JwtAuthPort::class);
        $jwt->shouldReceive('user')
            ->once()
            ->andReturn($user);

        $useCase = new GetAuthenticatedUserUseCase($jwt);

        self::assertSame($user, $useCase->execute());
    }

    public function test_throws_exception_when_no_authenticated_user_exists(): void
    {
        $jwt = Mockery::mock(JwtAuthPort::class);
        $jwt->shouldReceive('user')
            ->once()
            ->andReturnNull();

        $useCase = new GetAuthenticatedUserUseCase($jwt);

        $this->expectException(AuthDomainException::class);
        $this->expectExceptionMessage('Nao autenticado.');

        $useCase->execute();
    }
}
