<?php

declare(strict_types=1);

namespace App\Application\Health\UseCases;

use App\Application\Health\Contracts\DatabaseHealthProbeContract;
use App\Application\Health\Dtos\SystemHealthDto;

final readonly class CheckSystemHealthUseCase
{
    public function __construct(
        private DatabaseHealthProbeContract $database,
    ) {}

    public function execute(): SystemHealthDto
    {
        return new SystemHealthDto(
            databaseAvailable: $this->database->isAvailable(),
        );
    }
}
