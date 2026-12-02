<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Health\UseCases;

use App\Application\Health\Contracts\DatabaseHealthProbeContract;
use App\Application\Health\UseCases\CheckSystemHealthUseCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CheckSystemHealthUseCaseTest extends TestCase
{
    #[Test]
    public function itIsHealthyWhenTheDatabaseIsAvailable(): void
    {
        $health = (new CheckSystemHealthUseCase($this->probe(true)))->execute();

        self::assertTrue($health->databaseAvailable);
        self::assertTrue($health->isHealthy());
    }

    #[Test]
    public function itIsUnhealthyWhenTheDatabaseIsUnavailable(): void
    {
        $health = (new CheckSystemHealthUseCase($this->probe(false)))->execute();

        self::assertFalse($health->databaseAvailable);
        self::assertFalse($health->isHealthy());
    }

    private function probe(bool $available): DatabaseHealthProbeContract
    {
        return new readonly class($available) implements DatabaseHealthProbeContract
        {
            public function __construct(private bool $available) {}

            public function isAvailable(): bool
            {
                return $this->available;
            }
        };
    }
}
