<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Profiles\Mappers;

use App\Domain\Profiles\ContractType;
use App\Domain\Profiles\Employment;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\ProfessionalProfile;
use App\Domain\Profiles\SalaryExpectation;
use App\Domain\Profiles\Skill;
use App\Domain\Profiles\SkillCategory;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Profiles\WorkingHours;
use App\Domain\Profiles\YearMonth;
use App\Infrastructure\Persistence\Profiles\Models\ProfessionalProfileModel;
use App\Infrastructure\Persistence\Profiles\Models\ProfileEmploymentModel;
use App\Infrastructure\Persistence\Profiles\Models\ProfileSkillModel;
use BackedEnum;
use Carbon\CarbonInterface;

final class ProfessionalProfileMapper
{
    public static function toDomain(ProfessionalProfileModel $model): ProfessionalProfile
    {
        $minimum = self::nullableInt($model->getAttribute('salary_min_annual'));
        $maximum = self::nullableInt($model->getAttribute('salary_max_annual'));

        return new ProfessionalProfile(
            userId: (int) $model->getAttribute('user_id'),
            headline: (string) $model->getAttribute('headline'),
            currentRole: self::nullableString($model->getAttribute('current_role_title')),
            summary: self::nullableString($model->getAttribute('summary')),
            skills: array_values(array_map(self::toSkill(...), $model->skills->all())),
            employments: array_values(array_map(self::toEmployment(...), $model->employments->all())),
            preferences: new JobPreferences(
                targetRoles: self::strings($model->getAttribute('target_roles')),
                preferredLocations: self::strings($model->getAttribute('preferred_locations')),
                contractTypes: array_map(ContractType::from(...), self::strings($model->getAttribute('contract_types'))),
                workingHours: array_map(WorkingHours::from(...), self::strings($model->getAttribute('working_hours'))),
                workingArrangements: array_map(WorkingArrangement::from(...), self::strings($model->getAttribute('working_arrangements'))),
                salary: $minimum === null && $maximum === null ? null : new SalaryExpectation($minimum, $maximum),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toProfileAttributes(ProfessionalProfile $profile): array
    {
        $preferences = $profile->preferences;

        return [
            'user_id' => $profile->userId,
            'headline' => $profile->headline,
            'current_role_title' => $profile->currentRole,
            'summary' => $profile->summary,
            'target_roles' => $preferences->targetRoles,
            'preferred_locations' => $preferences->preferredLocations,
            'contract_types' => self::values($preferences->contractTypes),
            'working_hours' => self::values($preferences->workingHours),
            'working_arrangements' => self::values($preferences->workingArrangements),
            'salary_min_annual' => $preferences->salary?->minimumAnnual,
            'salary_max_annual' => $preferences->salary?->maximumAnnual,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function toSkillAttributes(ProfessionalProfile $profile): array
    {
        return array_map(
            static fn (Skill $skill, int $position): array => [
                'name' => $skill->name,
                'category' => $skill->category->value,
                'years_of_experience' => $skill->yearsOfExperience,
                'position' => $position,
            ],
            $profile->skills,
            array_keys($profile->skills),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function toEmploymentAttributes(ProfessionalProfile $profile): array
    {
        return array_map(
            static fn (Employment $employment, int $position): array => [
                'employer' => $employment->employer,
                'job_title' => $employment->jobTitle,
                'location' => $employment->location,
                'start_month' => self::toDate($employment->startMonth),
                'end_month' => $employment->endMonth === null ? null : self::toDate($employment->endMonth),
                'responsibilities' => $employment->responsibilities,
                'achievements' => $employment->achievements,
                'position' => $position,
            ],
            $profile->employments,
            array_keys($profile->employments),
        );
    }

    private static function toSkill(ProfileSkillModel $model): Skill
    {
        return new Skill(
            name: (string) $model->getAttribute('name'),
            category: SkillCategory::from((string) $model->getAttribute('category')),
            yearsOfExperience: self::nullableInt($model->getAttribute('years_of_experience')),
        );
    }

    private static function toEmployment(ProfileEmploymentModel $model): Employment
    {
        $end = $model->getAttribute('end_month');

        return new Employment(
            employer: (string) $model->getAttribute('employer'),
            jobTitle: (string) $model->getAttribute('job_title'),
            location: self::nullableString($model->getAttribute('location')),
            startMonth: self::toYearMonth($model->getAttribute('start_month')),
            endMonth: $end === null ? null : self::toYearMonth($end),
            responsibilities: self::strings($model->getAttribute('responsibilities')),
            achievements: self::strings($model->getAttribute('achievements')),
        );
    }

    private static function toYearMonth(mixed $date): YearMonth
    {
        if (! $date instanceof CarbonInterface) {
            throw new \UnexpectedValueException('Expected an employment month date.');
        }

        return new YearMonth($date->year, $date->month);
    }

    private static function toDate(YearMonth $month): string
    {
        return $month->toString().'-01';
    }

    /**
     * @param  list<BackedEnum>  $values
     * @return list<string|int>
     */
    private static function values(array $values): array
    {
        return array_map(static fn (BackedEnum $value): string|int => $value->value, $values);
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $value): string => (string) $value, $values));
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
