<?php

declare(strict_types=1);

namespace Tests\Support;

final class ProfilePayloads
{
    /**
     * @param  array<string, mixed>  $overrides  top-level keys replace the defaults; preferences are merged
     * @return array<string, mixed>
     */
    public static function valid(array $overrides = []): array
    {
        $preferences = [
            'target_roles' => ['Senior Engineer'],
            'preferred_locations' => ['Leeds'],
            'contract_types' => ['permanent'],
            'working_hours' => ['full_time'],
            'working_arrangements' => ['remote', 'hybrid'],
            'salary_min_annual' => 50000,
            'salary_max_annual' => 65000,
        ];

        if (isset($overrides['preferences']) && is_array($overrides['preferences'])) {
            $overrides['preferences'] = array_replace($preferences, $overrides['preferences']);
        }

        return array_replace([
            'headline' => 'Backend engineer',
            'current_role' => 'Software Engineer',
            'summary' => 'Synthetic summary for automated tests.',
            'skills' => [
                ['name' => 'PHP', 'category' => 'programming_language', 'years_of_experience' => 5],
                ['name' => 'Laravel', 'category' => 'framework', 'years_of_experience' => null],
            ],
            'employments' => [self::employment()],
            'preferences' => $preferences,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function employment(array $overrides = []): array
    {
        return array_replace([
            'employer' => 'Example Ltd',
            'job_title' => 'Developer',
            'location' => 'Leeds',
            'start_month' => '2020-01',
            'end_month' => null,
            'responsibilities' => ['Build APIs'],
            'achievements' => ['Shipped the billing service'],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    public static function minimal(): array
    {
        return [
            'headline' => 'Minimal headline',
            'current_role' => null,
            'summary' => null,
            'skills' => [],
            'employments' => [],
            'preferences' => [
                'target_roles' => [],
                'preferred_locations' => [],
                'contract_types' => [],
                'working_hours' => [],
                'working_arrangements' => [],
                'salary_min_annual' => null,
                'salary_max_annual' => null,
            ],
        ];
    }
}
