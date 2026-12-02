<?php

declare(strict_types=1);

namespace App\Http\Resources\Profiles;

use App\Domain\Profiles\ContractType;
use App\Domain\Profiles\Employment;
use App\Domain\Profiles\ProfessionalProfile;
use App\Domain\Profiles\Skill;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Profiles\WorkingHours;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ProfessionalProfile $resource
 */
final class ProfessionalProfileResource extends JsonResource
{
    public function __construct(ProfessionalProfile $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->resource;
        $preferences = $profile->preferences;

        return [
            'headline' => $profile->headline,
            'current_role' => $profile->currentRole,
            'summary' => $profile->summary,
            'skills' => array_map(static fn (Skill $skill): array => [
                'name' => $skill->name,
                'category' => $skill->category->value,
                'years_of_experience' => $skill->yearsOfExperience,
            ], $profile->skills),
            'employments' => array_map(static fn (Employment $employment): array => [
                'employer' => $employment->employer,
                'job_title' => $employment->jobTitle,
                'location' => $employment->location,
                'start_month' => $employment->startMonth->toString(),
                'end_month' => $employment->endMonth?->toString(),
                'responsibilities' => $employment->responsibilities,
                'achievements' => $employment->achievements,
            ], $profile->employments),
            'preferences' => [
                'target_roles' => $preferences->targetRoles,
                'preferred_locations' => $preferences->preferredLocations,
                'contract_types' => array_map(static fn (ContractType $type): string => $type->value, $preferences->contractTypes),
                'working_hours' => array_map(static fn (WorkingHours $hours): string => $hours->value, $preferences->workingHours),
                'working_arrangements' => array_map(static fn (WorkingArrangement $arrangement): string => $arrangement->value, $preferences->workingArrangements),
                'salary_min_annual' => $preferences->salary?->minimumAnnual,
                'salary_max_annual' => $preferences->salary?->maximumAnnual,
            ],
        ];
    }
}
