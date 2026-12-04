<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\Dtos\JobSearchResultDto;
use App\Domain\Jobs\JobSource;

final class FakeJobProvider implements JobProviderContract
{
    /** @var list<array{criteria: JobSearchCriteriaDto, offset: int, limit: int}> */
    public array $searches = [];

    /** @var list<string> */
    public array $lookups = [];

    /**
     * @param  array<array-key, JobDetailDto>  $jobs  keyed by job identifier
     */
    public function __construct(
        private readonly JobSearchResultDto $searchResult = new JobSearchResultDto([], 0),
        private readonly array $jobs = [],
        private readonly JobSource $source = JobSource::Reed,
    ) {}

    public function source(): JobSource
    {
        return $this->source;
    }

    public function search(JobSearchCriteriaDto $criteria, int $offset, int $limit): JobSearchResultDto
    {
        $this->searches[] = ['criteria' => $criteria, 'offset' => $offset, 'limit' => $limit];

        return $this->searchResult;
    }

    public function find(string $jobId): ?JobDetailDto
    {
        $this->lookups[] = $jobId;

        return $this->jobs[$jobId] ?? null;
    }
}
