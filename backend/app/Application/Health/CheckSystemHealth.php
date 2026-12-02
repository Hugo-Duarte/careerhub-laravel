<?php

declare(strict_types=1);

namespace App\Application\Health;

final readonly class CheckSystemHealth
{
    public function __construct(
        private DatabaseHealthProbeContract $database,
    ) {}

    public function execute(): SystemHealth
    {
        return new SystemHealth(
            databaseAvailable: $this->database->isAvailable(),
        );
    }
}
