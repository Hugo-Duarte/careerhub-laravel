<?php

declare(strict_types=1);

namespace App\Application\JobApplications\Dtos;

final readonly class JobApplicationPageDto
{
    /**
     * @param  list<JobApplicationListItemDto>  $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
        public int $totalPages,
    ) {}
}
