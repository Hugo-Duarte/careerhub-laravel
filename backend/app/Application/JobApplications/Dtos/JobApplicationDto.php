<?php

declare(strict_types=1);

namespace App\Application\JobApplications\Dtos;

use App\Domain\JobApplications\ApplicationStatus;
use Carbon\CarbonImmutable;

final readonly class JobApplicationDto
{
    public function __construct(
        public ApplicationStatus $status,
        public ?CarbonImmutable $appliedOn,
        public ?CarbonImmutable $followUpOn,
        public ?string $notes,
    ) {}
}
