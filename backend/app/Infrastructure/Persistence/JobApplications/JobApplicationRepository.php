<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\JobApplications;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\JobApplications\Dtos\JobApplicationListItemDto;
use App\Application\JobApplications\Dtos\JobApplicationPageDto;
use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\JobApplication;
use App\Domain\Jobs\JobSource;
use App\Infrastructure\Persistence\JobApplications\Mappers\JobApplicationMapper;
use App\Infrastructure\Persistence\JobApplications\Models\JobApplicationModel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use LogicException;

final readonly class JobApplicationRepository implements JobApplicationRepositoryContract
{
    private const string SAVED_JOB_UNIQUE_INDEX = 'job_applications_saved_job_unique';

    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    public function findForSavedJob(int $userId, int $savedJobId): ?JobApplication
    {
        $model = $this->forSavedJob($userId, $savedJobId)->first();

        return $model === null ? null : JobApplicationMapper::toDomain($model);
    }

    public function pageForUser(int $userId, ?ApplicationStatus $status, int $page, int $perPage): JobApplicationPageDto
    {
        $paginator = JobApplicationModel::query()
            ->join('saved_jobs', 'saved_jobs.id', '=', 'job_applications.saved_job_id')
            ->where('job_applications.user_id', $userId)
            ->when($status !== null, fn (Builder $query) => $query->where('job_applications.status', $status?->value))
            ->select([
                'job_applications.*',
                'saved_jobs.title as job_title',
                'saved_jobs.employer_name as job_employer_name',
                'saved_jobs.location as job_location',
                'saved_jobs.source as job_source',
            ])
            ->orderByDesc('job_applications.updated_at')
            ->orderByDesc('job_applications.id')
            ->paginate(perPage: $perPage, page: $page);

        return new JobApplicationPageDto(
            items: array_values(array_map(static fn (JobApplicationModel $model): JobApplicationListItemDto => new JobApplicationListItemDto(
                application: JobApplicationMapper::toDomain($model),
                jobTitle: (string) $model->getAttribute('job_title'),
                jobEmployerName: self::nullableString($model->getAttribute('job_employer_name')),
                jobLocation: self::nullableString($model->getAttribute('job_location')),
                jobSource: JobSource::from((string) $model->getAttribute('job_source')),
            ), $paginator->items())),
            page: $page,
            perPage: $perPage,
            total: $paginator->total(),
            totalPages: $paginator->lastPage(),
        );
    }

    public function add(JobApplication $application): JobApplication
    {
        try {
            $model = $this->connection->transaction(
                static fn (): JobApplicationModel => JobApplicationModel::query()->create(JobApplicationMapper::toAttributes($application)),
            );
        } catch (UniqueConstraintViolationException $exception) {
            if ($exception->index !== self::SAVED_JOB_UNIQUE_INDEX) {
                throw $exception;
            }

            throw new JobApplicationAlreadyExistsException;
        }

        return JobApplicationMapper::toDomain($model->refresh());
    }

    public function update(JobApplication $application, int $expectedVersion): JobApplication
    {
        $attributes = JobApplicationMapper::toAttributes($application);
        $updated = $this->forSavedJob($application->userId, $application->savedJobId)
            ->whereKey($application->id ?? throw new LogicException('Only a stored application can be updated.'))
            ->where('version', $expectedVersion)
            ->update([
                'status' => $attributes['status'],
                'applied_on' => $attributes['applied_on'],
                'follow_up_on' => $attributes['follow_up_on'],
                'notes' => $attributes['notes'],
                'version' => $expectedVersion + 1,
            ]);

        if ($updated === 0) {
            throw $this->forSavedJob($application->userId, $application->savedJobId)->exists()
                ? new JobApplicationChangedException
                : new JobApplicationNotFoundException;
        }

        return $this->findForSavedJob($application->userId, $application->savedJobId)
            ?? throw new JobApplicationNotFoundException;
    }

    public function deleteForSavedJob(int $userId, int $savedJobId): bool
    {
        return $this->forSavedJob($userId, $savedJobId)->delete() > 0;
    }

    /**
     * @return Builder<JobApplicationModel>
     */
    private function forSavedJob(int $userId, int $savedJobId): Builder
    {
        return JobApplicationModel::query()
            ->where('user_id', $userId)
            ->where('saved_job_id', $savedJobId);
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
