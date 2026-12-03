<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Jobs\JobSource;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Carbon\CarbonImmutable;

final readonly class JobDetailDto
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $employerName,
        public ?string $location,
        public ?SalaryDto $salary,
        public ?CarbonImmutable $postedOn,
        public ?CarbonImmutable $expiresOn,
        public string $description,
        public ?ContractType $contractType,
        public ?WorkingHours $workingHours,
        public ?string $listingUrl,
        public ?string $externalApplicationUrl,
        public string $sourceName,
        public JobSource $source,
    ) {}
}
