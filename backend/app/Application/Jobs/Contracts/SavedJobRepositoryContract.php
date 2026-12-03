<?php

declare(strict_types=1);

namespace App\Application\Jobs\Contracts;

use App\Application\Jobs\Dtos\SavedJobPageDto;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;

interface SavedJobRepositoryContract
{
    /**
     * Newest first.
     */
    public function pageForUser(int $userId, int $page, int $perPage): SavedJobPageDto;

    public function findForUser(int $userId, int $savedJobId): ?SavedJob;

    public function hasProviderJob(int $userId, JobSource $source, string $providerJobId): bool;

    /**
     * Returns the stored job with its id and save time.
     *
     * @throws SavedJobAlreadyExistsException
     */
    public function add(SavedJob $job): SavedJob;

    /**
     * @throws SavedJobNotFoundException
     */
    public function update(SavedJob $job): SavedJob;

    public function deleteForUser(int $userId, int $savedJobId): bool;
}
