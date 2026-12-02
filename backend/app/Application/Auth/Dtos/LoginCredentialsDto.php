<?php

declare(strict_types=1);

namespace App\Application\Auth\Dtos;

use SensitiveParameter;

final readonly class LoginCredentialsDto
{
    public function __construct(
        public string $email,
        #[SensitiveParameter] public string $password,
    ) {}
}
