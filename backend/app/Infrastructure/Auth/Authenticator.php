<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\LoginCredentials;
use App\Infrastructure\Persistence\Users\Mappers\UserMapper;
use App\Infrastructure\Persistence\Users\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Session\Session;
use LogicException;

/**
 * Laravel session-guard implementation used for Sanctum SPA cookie
 * authentication. Regenerates the session on login (session fixation) and
 * invalidates it, including the CSRF token, on logout.
 */
final readonly class Authenticator implements AuthenticatorContract
{
    public function __construct(
        private StatefulGuard $guard,
        private Session $session,
    ) {}

    public function attempt(LoginCredentials $credentials): ?AuthenticatedUser
    {
        $authenticated = $this->guard->attempt([
            'email' => $credentials->email,
            'password' => $credentials->password,
        ]);

        if (! $authenticated) {
            return null;
        }

        $this->session->regenerate();

        return $this->map($this->guard->user());
    }

    public function logout(): void
    {
        $this->guard->logout();
        $this->session->invalidate();
        $this->session->regenerateToken();
    }

    public function currentUser(): ?AuthenticatedUser
    {
        $user = $this->guard->user();

        return $user === null ? null : $this->map($user);
    }

    private function map(?Authenticatable $user): AuthenticatedUser
    {
        if (! $user instanceof User) {
            throw new LogicException('The session guard returned an unexpected user type.');
        }

        return UserMapper::toAuthenticatedUser($user);
    }
}
