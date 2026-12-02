<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\Dtos\JobSearchPageDto;
use InvalidArgumentException;

final readonly class SearchJobsUseCase
{
    public const int RESULTS_PER_PAGE = 25;

    public const int MAXIMUM_PAGE = 100;

    public function __construct(
        private JobProviderContract $jobs,
    ) {}

    public function execute(JobSearchCriteriaDto $criteria, int $page = 1): JobSearchPageDto
    {
        if ($page < 1 || $page > self::MAXIMUM_PAGE) {
            throw new InvalidArgumentException('The page must be between 1 and '.self::MAXIMUM_PAGE.'.');
        }

        $result = $this->jobs->search($criteria, ($page - 1) * self::RESULTS_PER_PAGE, self::RESULTS_PER_PAGE);

        return new JobSearchPageDto(
            jobs: $result->jobs,
            page: $page,
            perPage: self::RESULTS_PER_PAGE,
            total: $result->total,
            totalPages: min((int) ceil($result->total / self::RESULTS_PER_PAGE), self::MAXIMUM_PAGE),
        );
    }
}
