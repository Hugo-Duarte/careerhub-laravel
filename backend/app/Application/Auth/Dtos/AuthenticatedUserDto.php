<?php

declare(strict_types=1);

namespace App\Application\Auth\Dtos;

final readonly class AuthenticatedUserDto
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}
}
