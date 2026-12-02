<?php

declare(strict_types=1);

namespace App\Http\RateLimiting;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

final readonly class JobSearchRateLimit
{
    public const string NAME = 'jobs';

    /**
     * Job requests per minute for one user, protecting the shared provider quota.
     */
    public const int REQUESTS_PER_USER = 30;

    public static function limits(Request $request): Limit
    {
        $userId = $request->user()?->getAuthIdentifier();

        return Limit::perMinute(self::REQUESTS_PER_USER)->by(
            is_int($userId) || is_string($userId) ? 'user:'.$userId : 'ip:'.$request->ip(),
        );
    }
}
