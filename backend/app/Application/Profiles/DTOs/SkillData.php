<?php

declare(strict_types=1);

namespace App\Application\Profiles\DTOs;

use App\Domain\Profiles\SkillCategory;

final readonly class SkillData
{
    public function __construct(
        public string $name,
        public SkillCategory $category,
        public ?int $yearsOfExperience,
    ) {}
}
