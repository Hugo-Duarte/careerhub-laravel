<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

enum WorkingArrangement: string
{
    case Remote = 'remote';
    case Hybrid = 'hybrid';
    case OnSite = 'on_site';
}
