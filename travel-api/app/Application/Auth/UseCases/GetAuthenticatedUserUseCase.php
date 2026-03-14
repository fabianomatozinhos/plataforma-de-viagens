<?php

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Ports\JwtAuthPort;
use App\Domain\Auth\Exceptions\AuthDomainException;
use App\Models\User;

readonly class GetAuthenticatedUserUseCase
{
    public function __construct(private JwtAuthPort $jwt)
    {
    }

    public function execute(): User
    {
        $user = $this->jwt->user();

        if (! $user) {
            throw AuthDomainException::unauthorized('Nao autenticado.');
        }

        return $user;
    }
}
