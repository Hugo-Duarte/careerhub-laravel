<?php

declare(strict_types=1);

namespace App\Domain\Shared;

enum ContractType: string
{
    case Permanent = 'permanent';
    case Contract = 'contract';
    case Temporary = 'temporary';
}
