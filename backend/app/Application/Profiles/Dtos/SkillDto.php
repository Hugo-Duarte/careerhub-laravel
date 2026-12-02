<?php

declare(strict_types=1);

namespace App\Application\Profiles\Dtos;

use App\Domain\Profiles\SkillCategory;

final readonly class SkillDto
{
    public function __construct(
        public string $name,
        public SkillCategory $category,
        public ?int $yearsOfExperience,
    ) {}
}
