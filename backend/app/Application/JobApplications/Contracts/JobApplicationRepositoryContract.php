<?php

declare(strict_types=1);

namespace App\Application\JobApplications\Contracts;

use App\Application\JobApplications\Dtos\JobApplicationPageDto;
use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\JobApplication;

interface JobApplicationRepositoryContract
{
    public function findForSavedJob(int $userId, int $savedJobId): ?JobApplication;

    /**
     * Most recently updated first.
     */
    public function pageForUser(int $userId, ?ApplicationStatus $status, int $page, int $perPage): JobApplicationPageDto;

    /**
     * @throws JobApplicationAlreadyExistsException
     */
    public function add(JobApplication $application): JobApplication;

    /**
     * Writes only if the stored record is still $application->id at $expectedVersion, and increments the version.
     *
     * @throws JobApplicationNotFoundException
     * @throws JobApplicationChangedException
     */
    public function update(JobApplication $application, int $expectedVersion): JobApplication;

    public function deleteForSavedJob(int $userId, int $savedJobId): bool;
}
