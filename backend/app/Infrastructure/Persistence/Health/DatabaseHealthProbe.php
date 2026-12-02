<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Health;

use App\Application\Health\Contracts\DatabaseHealthProbeContract;
use Illuminate\Database\ConnectionInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final readonly class DatabaseHealthProbe implements DatabaseHealthProbeContract
{
    public function __construct(
        private ConnectionInterface $connection,
        private LoggerInterface $logger,
    ) {}

    public function isAvailable(): bool
    {
        try {
            $this->connection->select('select 1');

            return true;
        } catch (Throwable $exception) {
            // Log only the exception class: driver messages can contain host or credential details.
            $this->logger->warning('Database health probe failed.', ['exception' => $exception::class]);

            return false;
        }
    }
}
