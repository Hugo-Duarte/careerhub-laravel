<?php

declare(strict_types=1);

namespace App\Domain\Jobs;

enum JobSource: string
{
    case Manual = 'manual';
    case Reed = 'reed';

    public function isProvider(): bool
    {
        return $this !== self::Manual;
    }
}
