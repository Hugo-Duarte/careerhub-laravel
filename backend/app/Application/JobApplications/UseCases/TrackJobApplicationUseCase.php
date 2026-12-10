<?php

declare(strict_types=1);

namespace App\Application\JobApplications\UseCases;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\JobApplications\Dtos\JobApplicationDto;
use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\JobApplications\InvalidJobApplicationException;
use App\Domain\JobApplications\JobApplication;

final readonly class TrackJobApplicationUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
        private JobApplicationRepositoryContract $applications,
    ) {}

    /**
     * @throws SavedJobNotFoundException
     * @throws JobApplicationAlreadyExistsException
     * @throws InvalidJobApplicationException
     */
    public function execute(int $userId, int $savedJobId, JobApplicationDto $data): JobApplication
    {
        $this->savedJobs->findForUser($userId, $savedJobId) ?? throw new SavedJobNotFoundException;

        if ($this->applications->findForSavedJob($userId, $savedJobId) !== null) {
            throw new JobApplicationAlreadyExistsException;
        }

        return $this->applications->add(new JobApplication(
            id: null,
            userId: $userId,
            savedJobId: $savedJobId,
            status: $data->status,
            appliedOn: $data->appliedOn,
            followUpOn: $data->followUpOn,
            notes: $data->notes,
        ));
    }
}
