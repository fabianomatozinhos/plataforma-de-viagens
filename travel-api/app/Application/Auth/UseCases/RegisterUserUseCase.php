<?php

namespace App\Application\Auth\UseCases;

use App\Application\Auth\DTO\RegisterUserData;
use App\Application\Auth\Ports\AuthUserRepositoryPort;
use App\Application\Auth\Ports\JwtAuthPort;
use App\Models\User;

readonly class RegisterUserUseCase
{
    public function __construct(
        private AuthUserRepositoryPort $users,
        private JwtAuthPort $jwt,
    ) {
    }

    /**
     * @return array{token: string, user: User}
     */
    public function execute(RegisterUserData $data): array
    {
        $user = $this->users->create($data);
        $token = $this->jwt->login($user);

        return [
            'token' => $token,
            'user' => $user,
        ];
    }
}
