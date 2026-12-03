<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Jobs;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Dtos\SavedJobPageDto;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use App\Infrastructure\Persistence\Jobs\Mappers\SavedJobMapper;
use App\Infrastructure\Persistence\Jobs\Models\SavedJobModel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class SavedJobRepository implements SavedJobRepositoryContract
{
    private const string PROVIDER_JOB_UNIQUE_INDEX = 'saved_jobs_user_provider_job_unique';

    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    public function pageForUser(int $userId, int $page, int $perPage): SavedJobPageDto
    {
        $paginator = $this->forUser($userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(perPage: $perPage, page: $page);

        return new SavedJobPageDto(
            jobs: array_values(array_map(SavedJobMapper::toDomain(...), $paginator->items())),
            page: $page,
            perPage: $perPage,
            total: $paginator->total(),
            totalPages: $paginator->lastPage(),
        );
    }

    public function findForUser(int $userId, int $savedJobId): ?SavedJob
    {
        $model = $this->forUser($userId)->whereKey($savedJobId)->first();

        return $model === null ? null : SavedJobMapper::toDomain($model);
    }

    public function hasProviderJob(int $userId, JobSource $source, string $providerJobId): bool
    {
        return $this->forUser($userId)
            ->where('source', $source->value)
            ->where('provider_job_id', $providerJobId)
            ->exists();
    }

    public function add(SavedJob $job): SavedJob
    {
        try {
            $model = $this->connection->transaction(
                static fn (): SavedJobModel => SavedJobModel::query()->create(SavedJobMapper::toAttributes($job)),
            );
        } catch (UniqueConstraintViolationException $exception) {
            if ($exception->index !== self::PROVIDER_JOB_UNIQUE_INDEX) {
                throw $exception;
            }

            throw new SavedJobAlreadyExistsException;
        }

        return SavedJobMapper::toDomain($model->refresh());
    }

    public function update(SavedJob $job): SavedJob
    {
        $model = ($job->id === null ? null : $this->forUser($job->userId)->whereKey($job->id)->first())
            ?? throw new SavedJobNotFoundException;

        $model->update(SavedJobMapper::toAttributes($job));

        return SavedJobMapper::toDomain($model->refresh());
    }

    public function deleteForUser(int $userId, int $savedJobId): bool
    {
        return $this->forUser($userId)->whereKey($savedJobId)->delete() > 0;
    }

    /**
     * @return Builder<SavedJobModel>
     */
    private function forUser(int $userId): Builder
    {
        return SavedJobModel::query()->where('user_id', $userId);
    }
}
