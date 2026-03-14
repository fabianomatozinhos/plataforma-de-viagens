<?php

namespace Tests\Unit;

use App\Application\Auth\DTO\RegisterUserData;
use App\Application\Auth\Ports\AuthUserRepositoryPort;
use App\Application\Auth\Ports\JwtAuthPort;
use App\Application\Auth\UseCases\GetAuthenticatedUserUseCase;
use App\Application\Auth\UseCases\LoginUserUseCase;
use App\Application\Auth\UseCases\LogoutUseCase;
use App\Application\Auth\UseCases\PromoteUserToAdminUseCase;
use App\Application\Auth\UseCases\RegisterUserUseCase;
use App\Http\Controllers\Api\AuthController;
use App\Models\User;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    public function test_me_returns_unauthorized_response_when_no_authenticated_user_exists(): void
    {
        $jwt = new class implements JwtAuthPort
        {
            public function attempt(array $credentials): ?string
            {
                return null;
            }

            public function login(User $user): string
            {
                return 'token-fake';
            }

            public function user(): ?User
            {
                return null;
            }

            public function logout(): void
            {
            }
        };

        $users = new class implements AuthUserRepositoryPort
        {
            public function create(RegisterUserData $data): User
            {
                return (new User())->forceFill([
                    'id' => '00000000-0000-0000-0000-000000000111',
                    'name' => $data->name,
                    'email' => $data->email,
                    'is_admin' => false,
                ]);
            }

            public function findById(string $id): ?User
            {
                return null;
            }

            public function promoteToAdmin(User $user): User
            {
                return $user;
            }
        };

        $controller = new AuthController(
            new RegisterUserUseCase($users, $jwt),
            new LoginUserUseCase($jwt),
            new GetAuthenticatedUserUseCase($jwt),
            new LogoutUseCase($jwt),
            new PromoteUserToAdminUseCase($users),
        );

        $response = $controller->me();

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame([
            'message' => 'Nao autenticado.',
        ], $response->getData(true));
    }
}
