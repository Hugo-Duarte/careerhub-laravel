<?php

declare(strict_types=1);

namespace App\Application\Jobs\Contracts;

use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\Dtos\JobSearchResultDto;
use App\Application\Jobs\Exceptions\JobProviderException;
use App\Domain\Jobs\JobSource;

interface JobProviderContract
{
    public function source(): JobSource;

    /**
     * @throws JobProviderException
     */
    public function search(JobSearchCriteriaDto $criteria, int $offset, int $limit): JobSearchResultDto;

    /**
     * Returns null when the provider has no such job, or it is no longer available.
     *
     * @throws JobProviderException
     */
    public function find(string $jobId): ?JobDetailDto;
}
