<?php

namespace App\Infrastructure\Auth;

use App\Application\Auth\Ports\JwtAuthPort;
use App\Models\User;

class JwtAuthAdapter implements JwtAuthPort
{
    public function attempt(array $credentials): ?string
    {
        $token = auth('api')->attempt($credentials);

        return $token ?: null;
    }

    public function login(User $user): string
    {
        return auth('api')->login($user);
    }

    public function user(): ?User
    {
        $user = auth('api')->user();

        return $user instanceof User ? $user : null;
    }

    public function logout(): void
    {
        auth('api')->logout();
    }
}
