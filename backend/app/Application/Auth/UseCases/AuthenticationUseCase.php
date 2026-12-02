<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Auth\Dtos\AuthenticatedUserDto;
use App\Application\Auth\Dtos\LoginCredentialsDto;
use App\Application\Auth\Exceptions\InvalidCredentialsException;

final readonly class AuthenticationUseCase
{
    public function __construct(
        private AuthenticatorContract $authenticator,
    ) {}

    /**
     * @throws InvalidCredentialsException
     */
    public function logIn(LoginCredentialsDto $credentials): AuthenticatedUserDto
    {
        return $this->authenticator->attempt($credentials) ?? throw new InvalidCredentialsException;
    }

    public function logOut(): void
    {
        $this->authenticator->logout();
    }

    public function currentUser(): ?AuthenticatedUserDto
    {
        return $this->authenticator->currentUser();
    }
}
