<?php

declare(strict_types=1);

namespace App\Application\JobApplications\Dtos;

use App\Domain\JobApplications\JobApplication;
use App\Domain\Jobs\JobSource;

final readonly class JobApplicationListItemDto
{
    public function __construct(
        public JobApplication $application,
        public string $jobTitle,
        public ?string $jobEmployerName,
        public ?string $jobLocation,
        public JobSource $jobSource,
    ) {}
}
