<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Users\Mappers;

use App\Application\Auth\Dtos\AuthenticatedUserDto;
use App\Infrastructure\Persistence\Users\Models\UserModel;

final class UserMapper
{
    public static function toAuthenticatedUser(UserModel $user): AuthenticatedUserDto
    {
        return new AuthenticatedUserDto(
            id: (int) $user->getKey(),
            name: (string) $user->getAttribute('name'),
            email: (string) $user->getAttribute('email'),
        );
    }
}
