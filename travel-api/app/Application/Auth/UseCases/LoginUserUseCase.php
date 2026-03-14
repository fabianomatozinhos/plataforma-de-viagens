<?php

namespace App\Application\Auth\UseCases;

use App\Application\Auth\DTO\LoginCredentialsData;
use App\Application\Auth\Ports\JwtAuthPort;
use App\Domain\Auth\Exceptions\AuthDomainException;
use App\Models\User;

readonly class LoginUserUseCase
{
    public function __construct(private JwtAuthPort $jwt)
    {
    }

    /**
     * @return array{token: string, user: User}
     */
    public function execute(LoginCredentialsData $credentials): array
    {
        $token = $this->jwt->attempt($credentials->toCredentials());

        if (! $token) {
            throw AuthDomainException::unauthorized('Credenciais invalidas.');
        }

        $user = $this->jwt->user();

        if (! $user) {
            throw AuthDomainException::unauthorized('Nao foi possivel recuperar usuario autenticado.');
        }

        return [
            'token' => $token,
            'user' => $user,
        ];
    }
}
