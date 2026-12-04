<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Application\Auth\Contracts\AuthenticatorContract;
use Illuminate\Http\Response;

final class LogoutController
{
    public function __invoke(AuthenticatorContract $authenticator): Response
    {
        $authenticator->logout();

        return response()->noContent();
    }
}
