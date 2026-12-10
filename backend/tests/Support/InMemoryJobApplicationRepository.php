<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\JobApplications\Dtos\JobApplicationPageDto;
use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\JobApplication;
use Carbon\CarbonImmutable;
use LogicException;

final class InMemoryJobApplicationRepository implements JobApplicationRepositoryContract
{
    /** @var array<int, JobApplication> keyed by saved job id */
    public array $applications = [];

    private int $nextId = 1;

    public function findForSavedJob(int $userId, int $savedJobId): ?JobApplication
    {
        $application = $this->applications[$savedJobId] ?? null;

        return $application?->userId === $userId ? $application : null;
    }

    public function pageForUser(int $userId, ?ApplicationStatus $status, int $page, int $perPage): JobApplicationPageDto
    {
        throw new LogicException('Listing is a direct contract call, tested against PostgreSQL.');
    }

    public function add(JobApplication $application): JobApplication
    {
        if (isset($this->applications[$application->savedJobId])) {
            throw new JobApplicationAlreadyExistsException;
        }

        $now = CarbonImmutable::now();

        return $this->applications[$application->savedJobId] = $this->withState($application, $this->nextId++, 1, $now, $now);
    }

    public function update(JobApplication $application, int $expectedVersion): JobApplication
    {
        $existing = $this->findForSavedJob($application->userId, $application->savedJobId)
            ?? throw new JobApplicationNotFoundException;

        if ($existing->id !== $application->id || $existing->version !== $expectedVersion) {
            throw new JobApplicationChangedException;
        }

        return $this->applications[$application->savedJobId] = $this->withState(
            $application,
            (int) $existing->id,
            $expectedVersion + 1,
            $existing->createdAt,
            CarbonImmutable::now(),
        );
    }

    public function deleteForSavedJob(int $userId, int $savedJobId): bool
    {
        if ($this->findForSavedJob($userId, $savedJobId) === null) {
            return false;
        }

        unset($this->applications[$savedJobId]);

        return true;
    }

    private function withState(JobApplication $application, int $id, int $version, ?CarbonImmutable $createdAt, CarbonImmutable $updatedAt): JobApplication
    {
        return new JobApplication(
            id: $id,
            userId: $application->userId,
            savedJobId: $application->savedJobId,
            status: $application->status,
            appliedOn: $application->appliedOn,
            followUpOn: $application->followUpOn,
            notes: $application->notes,
            version: $version,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }
}
