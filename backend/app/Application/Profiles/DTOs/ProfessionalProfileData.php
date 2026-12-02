<?php

declare(strict_types=1);

namespace App\Application\Profiles\DTOs;

final readonly class ProfessionalProfileData
{
    /**
     * @param  list<SkillData>  $skills
     * @param  list<EmploymentData>  $employments
     */
    public function __construct(
        public string $headline,
        public ?string $currentRole,
        public ?string $summary,
        public array $skills,
        public array $employments,
        public JobPreferencesData $preferences,
    ) {}
}
