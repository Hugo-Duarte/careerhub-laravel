<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Application\Profiles\DTOs\EmploymentData;
use App\Application\Profiles\DTOs\JobPreferencesData;
use App\Application\Profiles\DTOs\ProfessionalProfileData;
use App\Application\Profiles\DTOs\SkillData;
use App\Domain\Profiles\ContractType;
use App\Domain\Profiles\Skill;
use App\Domain\Profiles\SkillCategory;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Profiles\WorkingHours;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ProfessionalProfileRequest extends FormRequest
{
    public const int MAXIMUM_SKILLS = 100;

    public const int MAXIMUM_EMPLOYMENTS = 30;

    public const int MAXIMUM_LIST_ITEMS = 20;

    public const int MAXIMUM_SALARY = 10_000_000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currentMonth = Carbon::now()->format('Y-m');

        return [
            'headline' => ['required', 'string', 'max:160'],
            'current_role' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:5000'],

            'skills' => ['present', 'array', 'max:'.self::MAXIMUM_SKILLS],
            'skills.*' => ['array:name,category,years_of_experience'],
            'skills.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'skills.*.category' => ['required', Rule::enum(SkillCategory::class)],
            'skills.*.years_of_experience' => ['nullable', 'integer:strict', 'between:0,'.Skill::MAXIMUM_YEARS_OF_EXPERIENCE],

            'employments' => ['present', 'array', 'max:'.self::MAXIMUM_EMPLOYMENTS],
            'employments.*' => ['array:employer,job_title,location,start_month,end_month,responsibilities,achievements'],
            'employments.*.employer' => ['required', 'string', 'max:160'],
            'employments.*.job_title' => ['required', 'string', 'max:160'],
            'employments.*.location' => ['nullable', 'string', 'max:160'],
            'employments.*.start_month' => ['required', 'date_format:Y-m', 'before_or_equal:'.$currentMonth],
            'employments.*.end_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:employments.*.start_month', 'before_or_equal:'.$currentMonth],
            'employments.*.responsibilities' => ['present', 'array', 'max:'.self::MAXIMUM_LIST_ITEMS],
            'employments.*.responsibilities.*' => ['required', 'string', 'max:500'],
            'employments.*.achievements' => ['present', 'array', 'max:'.self::MAXIMUM_LIST_ITEMS],
            'employments.*.achievements.*' => ['required', 'string', 'max:500'],

            'preferences' => ['required', 'array:target_roles,preferred_locations,contract_types,working_hours,working_arrangements,salary_min_annual,salary_max_annual'],
            'preferences.target_roles' => ['present', 'array', 'max:'.self::MAXIMUM_LIST_ITEMS],
            'preferences.target_roles.*' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'preferences.preferred_locations' => ['present', 'array', 'max:'.self::MAXIMUM_LIST_ITEMS],
            'preferences.preferred_locations.*' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'preferences.contract_types' => ['present', 'array'],
            'preferences.contract_types.*' => ['distinct', Rule::enum(ContractType::class)],
            'preferences.working_hours' => ['present', 'array'],
            'preferences.working_hours.*' => ['distinct', Rule::enum(WorkingHours::class)],
            'preferences.working_arrangements' => ['present', 'array'],
            'preferences.working_arrangements.*' => ['distinct', Rule::enum(WorkingArrangement::class)],
            'preferences.salary_min_annual' => ['nullable', 'integer:strict', 'between:0,'.self::MAXIMUM_SALARY],
            'preferences.salary_max_annual' => ['nullable', 'integer:strict', 'between:0,'.self::MAXIMUM_SALARY],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $minimum = $this->input('preferences.salary_min_annual');
                $maximum = $this->input('preferences.salary_max_annual');

                if (is_int($minimum) && is_int($maximum) && $minimum > $maximum) {
                    $validator->errors()->add(
                        'preferences.salary_max_annual',
                        'The maximum salary must be greater than or equal to the minimum salary.',
                    );
                }
            },
        ];
    }

    public function toData(): ProfessionalProfileData
    {
        return new ProfessionalProfileData(
            headline: $this->string('headline')->toString(),
            currentRole: $this->nullableString($this->input('current_role')),
            summary: $this->nullableString($this->input('summary')),
            skills: array_map($this->toSkill(...), $this->items('skills')),
            employments: array_map($this->toEmployment(...), $this->items('employments')),
            preferences: new JobPreferencesData(
                targetRoles: $this->strings($this->input('preferences.target_roles')),
                preferredLocations: $this->strings($this->input('preferences.preferred_locations')),
                contractTypes: array_map(ContractType::from(...), $this->strings($this->input('preferences.contract_types'))),
                workingHours: array_map(WorkingHours::from(...), $this->strings($this->input('preferences.working_hours'))),
                workingArrangements: array_map(WorkingArrangement::from(...), $this->strings($this->input('preferences.working_arrangements'))),
                salaryMinimumAnnual: $this->nullableInt($this->input('preferences.salary_min_annual')),
                salaryMaximumAnnual: $this->nullableInt($this->input('preferences.salary_max_annual')),
            ),
        );
    }

    /**
     * @param  array<mixed>  $skill
     */
    private function toSkill(array $skill): SkillData
    {
        return new SkillData(
            name: (string) ($skill['name'] ?? ''),
            category: SkillCategory::from((string) ($skill['category'] ?? '')),
            yearsOfExperience: $this->nullableInt($skill['years_of_experience'] ?? null),
        );
    }

    /**
     * @param  array<mixed>  $employment
     */
    private function toEmployment(array $employment): EmploymentData
    {
        return new EmploymentData(
            employer: (string) ($employment['employer'] ?? ''),
            jobTitle: (string) ($employment['job_title'] ?? ''),
            location: $this->nullableString($employment['location'] ?? null),
            startMonth: (string) ($employment['start_month'] ?? ''),
            endMonth: $this->nullableString($employment['end_month'] ?? null),
            responsibilities: $this->strings($employment['responsibilities'] ?? []),
            achievements: $this->strings($employment['achievements'] ?? []),
        );
    }

    /**
     * @return list<array<mixed>>
     */
    private function items(string $key): array
    {
        $items = $this->input($key);

        return is_array($items) ? array_values(array_filter($items, is_array(...))) : [];
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_map(static fn (mixed $value): string => (string) $value, $values)) : [];
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}
