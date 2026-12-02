<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;

final readonly class JobPreferences
{
    /** @var list<string> */
    public array $targetRoles;

    /** @var list<string> */
    public array $preferredLocations;

    /** @var list<ContractType> */
    public array $contractTypes;

    /** @var list<WorkingHours> */
    public array $workingHours;

    /** @var list<WorkingArrangement> */
    public array $workingArrangements;

    /**
     * @param  list<string>  $targetRoles
     * @param  list<string>  $preferredLocations
     * @param  list<ContractType>  $contractTypes
     * @param  list<WorkingHours>  $workingHours
     * @param  list<WorkingArrangement>  $workingArrangements
     */
    public function __construct(
        array $targetRoles = [],
        array $preferredLocations = [],
        array $contractTypes = [],
        array $workingHours = [],
        array $workingArrangements = [],
        public ?SalaryExpectation $salary = null,
    ) {
        $this->targetRoles = Text::requiredList($targetRoles, 'Target role');
        $this->preferredLocations = Text::requiredList($preferredLocations, 'Preferred location');
        $this->contractTypes = Text::distinctEnums($contractTypes, 'Contract types');
        $this->workingHours = Text::distinctEnums($workingHours, 'Working hours');
        $this->workingArrangements = Text::distinctEnums($workingArrangements, 'Working arrangements');
    }
}
