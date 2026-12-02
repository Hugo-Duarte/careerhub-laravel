<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\Authenticator;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\LoginCredentials;
use App\Application\Auth\Exceptions\InvalidCredentials;

/**
 * The authentication use case: logging in, logging out and identifying the
 * current user of a session.
 */
final readonly class AuthenticationUseCase
{
    public function __construct(
        private Authenticator $authenticator,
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
