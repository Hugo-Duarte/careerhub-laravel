<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use App\Application\Auth\Dtos\AuthenticatedUserDto;
use App\Application\Auth\Dtos\LoginCredentialsDto;

interface AuthenticatorContract
{
    /**
     * Authenticates the credentials and starts a fresh authenticated session.
     * Returns null when the credentials are invalid.
     */
    public function attempt(LoginCredentialsDto $credentials): ?AuthenticatedUserDto;

    /**
     * Ends the authenticated session and invalidates it.
     */
    public function logout(): void;

    public function currentUser(): ?AuthenticatedUserDto;
}
