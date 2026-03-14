<?php

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Ports\JwtAuthPort;

readonly class LogoutUseCase
{
    public function __construct(private JwtAuthPort $jwt)
    {
    }

    public function execute(): void
    {
        $this->jwt->logout();
    }
}
