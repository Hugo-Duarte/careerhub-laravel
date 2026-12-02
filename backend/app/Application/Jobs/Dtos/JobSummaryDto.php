<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use DateTimeImmutable;

final readonly class JobSummaryDto
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $employerName,
        public ?string $location,
        public ?SalaryDto $salary,
        public ?DateTimeImmutable $postedOn,
        public ?DateTimeImmutable $expiresOn,
        public ?string $summary,
        public ?string $listingUrl,
    ) {}
}
