<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Domain\Jobs\SavedJob;

final readonly class GetSavedJobUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
    ) {}

    public function execute(int $userId, int $savedJobId): ?SavedJob
    {
        return $this->savedJobs->findForUser($userId, $savedJobId);
    }
}
