<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

final readonly class JobSearchPageDto
{
    /**
     * @param  list<JobSummaryDto>  $jobs
     */
    public function __construct(
        public array $jobs,
        public int $page,
        public int $perPage,
        public int $total,
        public int $totalPages,
    ) {}
}
