<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Http\Resources\Auth\AuthenticatedUserResource;
use Illuminate\Auth\AuthenticationException;

final class CurrentUserController
{
    public function __invoke(AuthenticationUseCase $authentication): AuthenticatedUserResource
    {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        return new AuthenticatedUserResource($user);
    }
}
