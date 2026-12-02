<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\DTOs\AuthenticatedUser;
use App\Application\Auth\DTOs\LoginCredentials;
use App\Application\Auth\Exceptions\InvalidCredentials;
use App\Application\Auth\UseCases\AuthenticationUseCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthenticator;

final class AuthenticationUseCaseTest extends TestCase
{
    private const string PASSWORD = 'correct-horse-battery';

    private AuthenticatedUser $user;

    private FakeAuthenticator $authenticator;

    private AuthenticationUseCase $authentication;

    protected function setUp(): void
    {
        $this->user = new AuthenticatedUser(1, 'Demo User', 'demo@example.test');
        $this->authenticator = new FakeAuthenticator($this->user, self::PASSWORD);
        $this->authentication = new AuthenticationUseCase($this->authenticator);
    }

    #[Test]
    public function logInReturnsTheAuthenticatedUserForValidCredentials(): void
    {
        $result = $this->authentication->logIn(new LoginCredentials('demo@example.test', self::PASSWORD));

        self::assertSame($this->user, $result);
        self::assertCount(1, $this->authenticator->attempts);
    }

    #[Test]
    public function logInThrowsInvalidCredentialsForAWrongPassword(): void
    {
        $this->expectException(InvalidCredentials::class);

        $this->authentication->logIn(new LoginCredentials('demo@example.test', 'wrong-password'));
    }

    #[Test]
    public function logInThrowsTheSameGenericErrorForAnUnknownAccount(): void
    {
        try {
            $this->authentication->logIn(new LoginCredentials('nobody@example.test', self::PASSWORD));
            self::fail('Expected InvalidCredentials.');
        } catch (InvalidCredentials $exception) {
            self::assertSame('The provided credentials are invalid.', $exception->getMessage());
        }
    }

    #[Test]
    public function logOutEndsTheAuthenticatedSession(): void
    {
        $this->authentication->logOut();

        self::assertSame(1, $this->authenticator->logoutCalls);
        self::assertNull($this->authentication->currentUser());
    }

    #[Test]
    public function currentUserReturnsTheAuthenticatedUser(): void
    {
        self::assertSame($this->user, $this->authentication->currentUser());
    }

    #[Test]
    public function currentUserReturnsNullWhenNobodyIsAuthenticated(): void
    {
        self::assertNull((new AuthenticationUseCase(new FakeAuthenticator))->currentUser());
    }
}
