<?php

declare(strict_types=1);

namespace App\Application\Profiles;

use App\Application\Profiles\DTOs\EmploymentData;
use App\Application\Profiles\DTOs\JobPreferencesData;
use App\Application\Profiles\DTOs\ProfessionalProfileData;
use App\Application\Profiles\DTOs\SkillData;
use App\Domain\Profiles\Employment;
use App\Domain\Profiles\InvalidProfessionalProfile;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\ProfessionalProfile;
use App\Domain\Profiles\SalaryExpectation;
use App\Domain\Profiles\Skill;
use App\Domain\Profiles\YearMonth;

final class ProfessionalProfileAssembler
{
    /**
     * @throws InvalidProfessionalProfile
     */
    public function toProfile(int $userId, ProfessionalProfileData $data): ProfessionalProfile
    {
        return new ProfessionalProfile(
            userId: $userId,
            headline: $data->headline,
            currentRole: $data->currentRole,
            summary: $data->summary,
            skills: array_map(
                static fn (SkillData $skill): Skill => new Skill($skill->name, $skill->category, $skill->yearsOfExperience),
                $data->skills,
            ),
            employments: array_map(
                static fn (EmploymentData $employment): Employment => new Employment(
                    employer: $employment->employer,
                    jobTitle: $employment->jobTitle,
                    location: $employment->location,
                    startMonth: YearMonth::fromString($employment->startMonth),
                    endMonth: $employment->endMonth === null ? null : YearMonth::fromString($employment->endMonth),
                    responsibilities: $employment->responsibilities,
                    achievements: $employment->achievements,
                ),
                $data->employments,
            ),
            preferences: $this->toPreferences($data->preferences),
        );
    }

    private function toPreferences(JobPreferencesData $data): JobPreferences
    {
        $salary = $data->salaryMinimumAnnual === null && $data->salaryMaximumAnnual === null
            ? null
            : new SalaryExpectation($data->salaryMinimumAnnual, $data->salaryMaximumAnnual);

        return new JobPreferences(
            targetRoles: $data->targetRoles,
            preferredLocations: $data->preferredLocations,
            contractTypes: $data->contractTypes,
            workingHours: $data->workingHours,
            workingArrangements: $data->workingArrangements,
            salary: $salary,
        );
    }
}
