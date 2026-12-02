<?php

declare(strict_types=1);

namespace App\Application\Profiles\DTOs;

use App\Domain\Profiles\ContractType;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Profiles\WorkingHours;

final readonly class JobPreferencesData
{
    /**
     * @param  list<string>  $targetRoles
     * @param  list<string>  $preferredLocations
     * @param  list<ContractType>  $contractTypes
     * @param  list<WorkingHours>  $workingHours
     * @param  list<WorkingArrangement>  $workingArrangements
     */
    public function __construct(
        public array $targetRoles,
        public array $preferredLocations,
        public array $contractTypes,
        public array $workingHours,
        public array $workingArrangements,
        public ?int $salaryMinimumAnnual,
        public ?int $salaryMaximumAnnual,
    ) {}
}
