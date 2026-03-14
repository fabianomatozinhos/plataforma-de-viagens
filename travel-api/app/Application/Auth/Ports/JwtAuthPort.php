<?php

namespace App\Application\Auth\Ports;

use App\Models\User;

interface JwtAuthPort
{
    /**
     * @param array<string, string> $credentials
     */
    public function attempt(array $credentials): ?string;

    public function login(User $user): string;

    public function user(): ?User;

    public function logout(): void;
}
