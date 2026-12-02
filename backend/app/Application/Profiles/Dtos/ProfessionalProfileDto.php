<?php

declare(strict_types=1);

namespace App\Application\Profiles\Dtos;

final readonly class ProfessionalProfileDto
{
    /**
     * @param  list<SkillDto>  $skills
     * @param  list<EmploymentDto>  $employments
     */
    public function __construct(
        public string $headline,
        public ?string $currentRole,
        public ?string $summary,
        public array $skills,
        public array $employments,
        public JobPreferencesDto $preferences,
    ) {}
}
