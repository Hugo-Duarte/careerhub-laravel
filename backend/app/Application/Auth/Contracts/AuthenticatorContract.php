<?php

declare(strict_types=1);

namespace App\Application\Auth\Contracts;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\LoginCredentials;

interface AuthenticatorContract
{
    /**
     * Authenticates the credentials and starts a fresh authenticated session.
     * Returns null when the credentials are invalid.
     */
    public function attempt(LoginCredentials $credentials): ?AuthenticatedUser;

    /**
     * Ends the authenticated session and invalidates it.
     */
    public function logout(): void;

    public function currentUser(): ?AuthenticatedUser;
}
