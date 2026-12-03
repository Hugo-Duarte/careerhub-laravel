<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Jobs\JobSource;
use Carbon\CarbonImmutable;

final readonly class JobSummaryDto
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $employerName,
        public ?string $location,
        public ?SalaryDto $salary,
        public ?CarbonImmutable $postedOn,
        public ?CarbonImmutable $expiresOn,
        public ?string $summary,
        public ?string $listingUrl,
        public JobSource $source,
    ) {}
}
