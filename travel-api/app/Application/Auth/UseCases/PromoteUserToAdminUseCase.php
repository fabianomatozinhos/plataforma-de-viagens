<?php

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Ports\AuthUserRepositoryPort;
use App\Domain\Auth\Exceptions\AuthDomainException;
use App\Models\User;

readonly class PromoteUserToAdminUseCase
{
    public function __construct(private AuthUserRepositoryPort $users)
    {
    }

    public function execute(User $actor, string $targetUserId): User
    {
        if (! $actor->is_admin) {
            throw AuthDomainException::forbidden('Apenas administradores podem promover usuarios.');
        }

        $target = $this->users->findById($targetUserId);

        if (! $target) {
            throw AuthDomainException::notFound('Usuario nao encontrado.');
        }

        if ($target->is_admin) {
            return $target;
        }

        return $this->users->promoteToAdmin($target);
    }
}
