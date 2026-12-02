<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Application\Auth\Exceptions\InvalidCredentialsException;
use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Http\RateLimiting\LoginRateLimit;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\AuthenticatedUserResource;
use Illuminate\Validation\ValidationException;

final class LoginController
{
    public function __invoke(
        LoginRequest $request,
        AuthenticationUseCase $authentication,
        LoginRateLimit $rateLimit,
    ): AuthenticatedUserResource {
        try {
            $user = $authentication->logIn($request->toCredentials());
        } catch (InvalidCredentialsException) {
            // Generic message: never reveal whether the account exists.
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $rateLimit->clearEmailAndIpLimit($request);

        return new AuthenticatedUserResource($user);
    }
}
