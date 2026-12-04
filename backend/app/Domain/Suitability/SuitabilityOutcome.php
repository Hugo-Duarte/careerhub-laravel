<?php

declare(strict_types=1);

namespace App\Domain\Suitability;

enum SuitabilityOutcome: string
{
    case Pass = 'pass';
    case Fail = 'fail';
    case Unknown = 'unknown';
}
