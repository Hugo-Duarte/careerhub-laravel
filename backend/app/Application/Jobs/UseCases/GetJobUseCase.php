<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Dtos\JobDetailDto;

final readonly class GetJobUseCase
{
    public function __construct(
        private JobProviderContract $jobs,
    ) {}

    public function execute(string $jobId): ?JobDetailDto
    {
        return $this->jobs->find($jobId);
    }
}
