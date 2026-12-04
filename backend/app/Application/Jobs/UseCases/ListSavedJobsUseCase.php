<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Dtos\SavedJobPageDto;
use InvalidArgumentException;

final readonly class ListSavedJobsUseCase
{
    public const int RESULTS_PER_PAGE = 25;

    public const int MAXIMUM_PAGE = 1000;

    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
    ) {}

    public function execute(int $userId, int $page = 1): SavedJobPageDto
    {
        if ($page < 1 || $page > self::MAXIMUM_PAGE) {
            throw new InvalidArgumentException('The page must be between 1 and '.self::MAXIMUM_PAGE.'.');
        }

        return $this->savedJobs->pageForUser($userId, $page, self::RESULTS_PER_PAGE);
    }
}
