<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Http\RateLimiting\LoginRateLimit;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\AuthenticatedUserResource;
use Illuminate\Validation\ValidationException;

final class LoginController
{
    public function __invoke(
        LoginRequest $request,
        AuthenticatorContract $authenticator,
        LoginRateLimit $rateLimit,
    ): AuthenticatedUserResource {
        // Generic message: never reveal whether the account exists.
        $user = $authenticator->attempt($request->toCredentials())
            ?? throw ValidationException::withMessages(['email' => __('auth.failed')]);

        $rateLimit->clearEmailAndIpLimit($request);

        return new AuthenticatedUserResource($user);
    }
}
