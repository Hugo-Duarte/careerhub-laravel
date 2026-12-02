<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Auth\Dtos\AuthenticatedUserDto;
use App\Application\Auth\Dtos\LoginCredentialsDto;

final class FakeAuthenticator implements AuthenticatorContract
{
    /** @var list<LoginCredentialsDto> */
    public array $attempts = [];

    public int $logoutCalls = 0;

    public function __construct(
        private ?AuthenticatedUserDto $user = null,
        private readonly ?string $validPassword = null,
    ) {}

    public function attempt(LoginCredentialsDto $credentials): ?AuthenticatedUserDto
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

    public function currentUser(): ?AuthenticatedUserDto
    {
        return $this->user;
    }
}
