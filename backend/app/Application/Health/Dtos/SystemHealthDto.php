<?php

declare(strict_types=1);

namespace App\Application\Health\Dtos;

final readonly class SystemHealthDto
{
    public function __construct(
        public bool $databaseAvailable,
    ) {}

    public function isHealthy(): bool
    {
        return $this->databaseAvailable;
    }
}
