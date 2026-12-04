<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Http\Resources\Auth\AuthenticatedUserResource;
use Illuminate\Auth\AuthenticationException;

final class CurrentUserController
{
    public function __invoke(AuthenticatorContract $authenticator): AuthenticatedUserResource
    {
        $user = $authenticator->currentUser() ?? throw new AuthenticationException;

        return new AuthenticatedUserResource($user);
    }
}
