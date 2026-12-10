<?php

declare(strict_types=1);

namespace App\Application\JobApplications\UseCases;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\JobApplications\Dtos\JobApplicationDto;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\JobApplications\InvalidJobApplicationException;
use App\Domain\JobApplications\JobApplication;

final readonly class UpdateJobApplicationUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
        private JobApplicationRepositoryContract $applications,
    ) {}

    /**
     * @throws SavedJobNotFoundException
     * @throws JobApplicationNotFoundException
     * @throws JobApplicationChangedException
     * @throws InvalidJobApplicationException
     */
    /**
     * The application must still be the record the client read ($expectedId) at the
     * version it read: one deleted and tracked again is a different record.
     */
    public function execute(int $userId, int $savedJobId, JobApplicationDto $data, int $expectedId, int $expectedVersion): JobApplication
    {
        $this->savedJobs->findForUser($userId, $savedJobId) ?? throw new SavedJobNotFoundException;
        $existing = $this->applications->findForSavedJob($userId, $savedJobId) ?? throw new JobApplicationNotFoundException;

        if ($existing->id !== $expectedId || $existing->version !== $expectedVersion) {
            throw new JobApplicationChangedException;
        }

        return $this->applications->update(new JobApplication(
            id: $expectedId,
            userId: $userId,
            savedJobId: $savedJobId,
            status: $data->status,
            appliedOn: $data->appliedOn,
            followUpOn: $data->followUpOn,
            notes: $data->notes,
            version: $existing->version,
            createdAt: $existing->createdAt,
        ), $expectedVersion);
    }
}
