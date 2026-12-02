<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Dtos\AuthenticatedUserDto;
use App\Application\Auth\Dtos\LoginCredentialsDto;
use App\Application\Auth\Exceptions\InvalidCredentialsException;
use App\Application\Auth\UseCases\AuthenticationUseCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthenticator;

final class AuthenticationUseCaseTest extends TestCase
{
    private const string PASSWORD = 'correct-horse-battery';

    private AuthenticatedUserDto $user;

    private FakeAuthenticator $authenticator;

    private AuthenticationUseCase $authentication;

    protected function setUp(): void
    {
        $this->user = new AuthenticatedUserDto(1, 'Demo User', 'demo@example.test');
        $this->authenticator = new FakeAuthenticator($this->user, self::PASSWORD);
        $this->authentication = new AuthenticationUseCase($this->authenticator);
    }

    #[Test]
    public function logInReturnsTheAuthenticatedUserForValidCredentials(): void
    {
        $result = $this->authentication->logIn(new LoginCredentialsDto('demo@example.test', self::PASSWORD));

        self::assertSame($this->user, $result);
        self::assertCount(1, $this->authenticator->attempts);
    }

    #[Test]
    public function logInThrowsInvalidCredentialsForAWrongPassword(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        $this->authentication->logIn(new LoginCredentialsDto('demo@example.test', 'wrong-password'));
    }

    #[Test]
    public function logInThrowsTheSameGenericErrorForAnUnknownAccount(): void
    {
        try {
            $this->authentication->logIn(new LoginCredentialsDto('nobody@example.test', self::PASSWORD));
            self::fail('Expected InvalidCredentialsException.');
        } catch (InvalidCredentialsException $exception) {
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
