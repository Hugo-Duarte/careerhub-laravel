<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use BackedEnum;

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
        $this->contractTypes = self::distinct($contractTypes, 'Contract types');
        $this->workingHours = self::distinct($workingHours, 'Working hours');
        $this->workingArrangements = self::distinct($workingArrangements, 'Working arrangements');
    }

    /**
     * @template T of BackedEnum
     *
     * @param  list<T>  $values
     * @return list<T>
     */
    private static function distinct(array $values, string $field): array
    {
        if (collect($values)->duplicatesStrict()->isNotEmpty()) {
            throw new InvalidProfessionalProfileException("{$field} must not contain duplicates.");
        }

        return $values;
    }
}
