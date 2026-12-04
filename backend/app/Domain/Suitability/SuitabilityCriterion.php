<?php

declare(strict_types=1);

namespace App\Domain\Suitability;

enum SuitabilityCriterion: string
{
    case ContractType = 'contract_type';
    case WorkingHours = 'working_hours';
    case Salary = 'salary';
    case TargetRole = 'target_role';
    case Location = 'location';
    case WorkingArrangement = 'working_arrangement';
}
