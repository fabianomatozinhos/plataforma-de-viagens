<?php

namespace App\Infrastructure\Persistence\Auth;

use App\Application\Auth\DTO\RegisterUserData;
use App\Application\Auth\Ports\AuthUserRepositoryPort;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class EloquentAuthUserRepository implements AuthUserRepositoryPort
{
    public function create(RegisterUserData $data): User
    {
        return User::query()->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => Hash::make($data->password),
        ]);
    }

    public function findById(string $id): ?User
    {
        return User::query()->find($id);
    }

    public function promoteToAdmin(User $user): User
    {
        $user->update([
            'is_admin' => true,
        ]);

        return $user->fresh();
    }
}
