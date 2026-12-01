<?php

declare(strict_types=1);

namespace App\Application\Health;

final readonly class SystemHealth
{
    public function __construct(
        public bool $databaseAvailable,
    ) {}

    public function isHealthy(): bool
    {
        return $this->databaseAvailable;
    }
}
