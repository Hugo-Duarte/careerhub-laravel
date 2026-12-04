<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Carbon\CarbonImmutable;

final readonly class ManualJobDto
{
    public function __construct(
        public string $title,
        public ?string $employerName = null,
        public ?string $location = null,
        public ?float $salaryMinimum = null,
        public ?float $salaryMaximum = null,
        public ?string $salaryCurrency = null,
        public ?SalaryPeriod $salaryPeriod = null,
        public ?CarbonImmutable $postedOn = null,
        public ?CarbonImmutable $expiresOn = null,
        public ?string $description = null,
        public ?ContractType $contractType = null,
        public ?WorkingHours $workingHours = null,
        public ?string $listingUrl = null,
    ) {}
}
