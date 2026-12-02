<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

final readonly class JobSearchResultDto
{
    /**
     * @param  list<JobSummaryDto>  $jobs
     */
    public function __construct(
        public array $jobs,
        public int $total,
    ) {}
}
