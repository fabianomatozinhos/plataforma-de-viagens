<?php

namespace App\Application\Auth\Ports;

use App\Application\Auth\DTO\RegisterUserData;
use App\Models\User;

interface AuthUserRepositoryPort
{
    public function create(RegisterUserData $data): User;

    public function findById(string $id): ?User;

    public function promoteToAdmin(User $user): User;
}
