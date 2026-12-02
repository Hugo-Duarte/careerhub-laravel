<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

final readonly class Skill
{
    public const int MAXIMUM_YEARS_OF_EXPERIENCE = 60;

    public string $name;

    public function __construct(
        string $name,
        public SkillCategory $category,
        public ?int $yearsOfExperience = null,
    ) {
        $this->name = Text::required($name, 'Skill name');

        if ($yearsOfExperience !== null && ($yearsOfExperience < 0 || $yearsOfExperience > self::MAXIMUM_YEARS_OF_EXPERIENCE)) {
            throw new InvalidProfessionalProfileException(sprintf(
                'Years of experience must be between 0 and %d.',
                self::MAXIMUM_YEARS_OF_EXPERIENCE,
            ));
        }
    }
}
