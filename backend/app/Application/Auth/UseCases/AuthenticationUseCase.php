<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\LoginCredentials;
use App\Application\Auth\Exceptions\InvalidCredentials;

final readonly class AuthenticationUseCase
{
    public function __construct(
        private AuthenticatorContract $authenticator,
    ) {}

    /**
     * @throws InvalidCredentials
     */
    public function logIn(LoginCredentials $credentials): AuthenticatedUser
    {
        return $this->authenticator->attempt($credentials) ?? throw new InvalidCredentials;
    }

    public function logOut(): void
    {
        $this->authenticator->logout();
    }

    public function currentUser(): ?AuthenticatedUser
    {
        return $this->authenticator->currentUser();
    }
}
