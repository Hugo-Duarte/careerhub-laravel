<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

enum ContractType: string
{
    case Permanent = 'permanent';
    case Contract = 'contract';
    case Temporary = 'temporary';
}
