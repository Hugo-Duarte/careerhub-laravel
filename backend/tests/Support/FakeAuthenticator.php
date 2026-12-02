<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\LoginCredentials;

final class FakeAuthenticator implements AuthenticatorContract
{
    /** @var list<LoginCredentials> */
    public array $attempts = [];

    public int $logoutCalls = 0;

    public function __construct(
        private ?AuthenticatedUser $user = null,
        private readonly ?string $validPassword = null,
    ) {}

    public function attempt(LoginCredentials $credentials): ?AuthenticatedUser
    {
        $this->attempts[] = $credentials;

        if ($this->user === null || $credentials->email !== $this->user->email || $credentials->password !== $this->validPassword) {
            return null;
        }

        return $this->user;
    }

    public function logout(): void
    {
        $this->logoutCalls++;
        $this->user = null;
    }

    public function currentUser(): ?AuthenticatedUser
    {
        return $this->user;
    }
}
