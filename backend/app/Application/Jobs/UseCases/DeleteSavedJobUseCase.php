<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;

final readonly class DeleteSavedJobUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
    ) {}

    /**
     * @throws SavedJobNotFoundException
     */
    public function execute(int $userId, int $savedJobId): void
    {
        if (! $this->savedJobs->deleteForUser($userId, $savedJobId)) {
            throw new SavedJobNotFoundException;
        }
    }
}
