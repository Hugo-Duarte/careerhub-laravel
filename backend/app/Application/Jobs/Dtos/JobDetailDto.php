<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use DateTimeImmutable;

final readonly class JobDetailDto
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $employerName,
        public ?string $location,
        public ?SalaryDto $salary,
        public ?DateTimeImmutable $postedOn,
        public ?DateTimeImmutable $expiresOn,
        public string $description,
        public ?ContractType $contractType,
        public ?WorkingHours $workingHours,
        public ?string $listingUrl,
        public ?string $externalApplicationUrl,
        public string $sourceName,
    ) {}
}
