<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Domain\Jobs\JobSource;

/** The name shown to users for where a saved job came from, used to credit the provider. */
final class JobSourceName
{
    public static function for(JobSource $source): string
    {
        return match ($source) {
            JobSource::Manual => 'Manual entry',
            JobSource::Reed => 'Reed',
        };
    }
}
