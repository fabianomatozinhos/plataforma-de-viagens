<?php

namespace Tests\Unit;

use App\Application\Auth\DTO\LoginCredentialsData;
use App\Application\Auth\Ports\JwtAuthPort;
use App\Application\Auth\UseCases\LoginUserUseCase;
use App\Domain\Auth\Exceptions\AuthDomainException;
use App\Models\User;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

class LoginUserUseCaseTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_throws_exception_when_credentials_are_invalid(): void
    {
        $jwt = Mockery::mock(JwtAuthPort::class);
        $jwt->shouldReceive('attempt')
            ->once()
            ->andReturnNull();

        $useCase = new LoginUserUseCase($jwt);

        $this->expectException(AuthDomainException::class);
        $this->expectExceptionMessage('Credenciais invalidas.');

        $useCase->execute(new LoginCredentialsData('invalido@empresa.com', 'senha-errada'));
    }

    public function test_throws_exception_when_token_is_generated_but_user_is_missing(): void
    {
        $jwt = Mockery::mock(JwtAuthPort::class);
        $jwt->shouldReceive('attempt')
            ->once()
            ->andReturn('token-valido');
        $jwt->shouldReceive('user')
            ->once()
            ->andReturnNull();

        $useCase = new LoginUserUseCase($jwt);

        $this->expectException(AuthDomainException::class);
        $this->expectExceptionMessage('Nao foi possivel recuperar usuario autenticado.');

        $useCase->execute(new LoginCredentialsData('user@empresa.com', 'secret123'));
    }

    public function test_returns_token_and_user_when_credentials_are_valid(): void
    {
        $user = new User([
            'name' => 'Teste',
            'email' => 'teste@empresa.com',
        ]);

        $jwt = Mockery::mock(JwtAuthPort::class);
        $jwt->shouldReceive('attempt')
            ->once()
            ->andReturn('token-valido');
        $jwt->shouldReceive('user')
            ->once()
            ->andReturn($user);

        $useCase = new LoginUserUseCase($jwt);

        $result = $useCase->execute(new LoginCredentialsData('teste@empresa.com', 'secret123'));

        self::assertSame('token-valido', $result['token']);
        self::assertSame($user, $result['user']);
    }
}
