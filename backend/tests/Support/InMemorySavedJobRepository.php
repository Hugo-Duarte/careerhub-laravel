<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Dtos\SavedJobPageDto;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use Carbon\CarbonImmutable;

final class InMemorySavedJobRepository implements SavedJobRepositoryContract
{
    /** @var array<int, SavedJob> */
    public array $jobs = [];

    private int $nextId = 1;

    public function pageForUser(int $userId, int $page, int $perPage): SavedJobPageDto
    {
        $owned = array_values(array_reverse(array_filter($this->jobs, static fn (SavedJob $job): bool => $job->userId === $userId)));

        return new SavedJobPageDto(
            jobs: array_slice($owned, ($page - 1) * $perPage, $perPage),
            page: $page,
            perPage: $perPage,
            total: count($owned),
            totalPages: max(1, (int) ceil(count($owned) / $perPage)),
        );
    }

    public function findForUser(int $userId, int $savedJobId): ?SavedJob
    {
        $job = $this->jobs[$savedJobId] ?? null;

        return $job?->userId === $userId ? $job : null;
    }

    public function hasProviderJob(int $userId, JobSource $source, string $providerJobId): bool
    {
        foreach ($this->jobs as $job) {
            if ($job->userId === $userId && $job->source === $source && $job->providerJobId === $providerJobId) {
                return true;
            }
        }

        return false;
    }

    public function add(SavedJob $job): SavedJob
    {
        if ($job->providerJobId !== null && $this->hasProviderJob($job->userId, $job->source, $job->providerJobId)) {
            throw new SavedJobAlreadyExistsException;
        }

        $stored = $this->withIdentity($job, $this->nextId++, CarbonImmutable::now());
        $this->jobs[(int) $stored->id] = $stored;

        return $stored;
    }

    public function update(SavedJob $job): SavedJob
    {
        $existing = $job->id === null ? null : $this->findForUser($job->userId, $job->id);

        if ($existing === null) {
            throw new SavedJobNotFoundException;
        }

        $stored = $this->withIdentity($job, (int) $existing->id, $existing->savedAt);
        $this->jobs[(int) $stored->id] = $stored;

        return $stored;
    }

    public function deleteForUser(int $userId, int $savedJobId): bool
    {
        if ($this->findForUser($userId, $savedJobId) === null) {
            return false;
        }

        unset($this->jobs[$savedJobId]);

        return true;
    }

    private function withIdentity(SavedJob $job, int $id, ?CarbonImmutable $savedAt): SavedJob
    {
        return new SavedJob(
            id: $id,
            userId: $job->userId,
            source: $job->source,
            providerJobId: $job->providerJobId,
            title: $job->title,
            employerName: $job->employerName,
            location: $job->location,
            salary: $job->salary,
            postedOn: $job->postedOn,
            expiresOn: $job->expiresOn,
            description: $job->description,
            contractType: $job->contractType,
            workingHours: $job->workingHours,
            listingUrl: $job->listingUrl,
            externalApplicationUrl: $job->externalApplicationUrl,
            capturedAt: $job->capturedAt,
            savedAt: $savedAt,
        );
    }
}
