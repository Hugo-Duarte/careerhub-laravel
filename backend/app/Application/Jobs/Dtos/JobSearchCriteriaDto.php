<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;

final readonly class JobSearchCriteriaDto
{
    /**
     * @param  list<ContractType>  $contractTypes
     * @param  list<WorkingHours>  $workingHours
     */
    public function __construct(
        public ?string $keywords = null,
        public ?string $location = null,
        public ?int $distanceMiles = null,
        public ?float $salaryMinimum = null,
        public ?float $salaryMaximum = null,
        public array $contractTypes = [],
        public array $workingHours = [],
    ) {}
}
