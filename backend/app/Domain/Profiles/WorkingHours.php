<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

enum WorkingHours: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
}
