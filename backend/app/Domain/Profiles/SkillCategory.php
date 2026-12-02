<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

enum SkillCategory: string
{
    case ProgrammingLanguage = 'programming_language';
    case Framework = 'framework';
    case Database = 'database';
    case CloudDevOps = 'cloud_devops';
    case Tool = 'tool';
    case Methodology = 'methodology';
    case SoftSkill = 'soft_skill';
    case Other = 'other';
}
