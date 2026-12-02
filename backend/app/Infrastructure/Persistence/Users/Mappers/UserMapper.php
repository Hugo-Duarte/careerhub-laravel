<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Users\Mappers;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Infrastructure\Persistence\Users\Models\User;

final class UserMapper
{
    public static function toAuthenticatedUser(User $user): AuthenticatedUser
    {
        return new AuthenticatedUser(
            id: (int) $user->getKey(),
            name: (string) $user->getAttribute('name'),
            email: (string) $user->getAttribute('email'),
        );
    }
}
