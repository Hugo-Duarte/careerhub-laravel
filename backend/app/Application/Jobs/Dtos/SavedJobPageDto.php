<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Jobs\SavedJob;

final readonly class SavedJobPageDto
{
    /**
     * @param  list<SavedJob>  $jobs
     */
    public function __construct(
        public array $jobs,
        public int $page,
        public int $perPage,
        public int $total,
        public int $totalPages,
    ) {}
}
