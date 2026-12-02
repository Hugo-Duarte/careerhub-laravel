<?php

declare(strict_types=1);

namespace App\Application\Jobs\Exceptions;

final class JobProviderRateLimitedException extends JobProviderException
{
    public function __construct(public readonly ?int $retryAfterSeconds = null)
    {
        parent::__construct('The job provider rate limit has been reached.');
    }
}
