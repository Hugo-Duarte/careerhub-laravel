<?php

declare(strict_types=1);

namespace App\Http\RateLimiting;

use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final readonly class LoginRateLimit
{
    public const string NAME = 'login';

    /**
     * Login attempts per minute for one normalised email address and IP.
     */
    public const int ATTEMPTS_PER_EMAIL_AND_IP = 5;

    /**
     * Login attempts per minute for one IP address, across all emails.
     */
    public const int ATTEMPTS_PER_IP = 20;

    public function __construct(private RateLimiter $limiter) {}

    /**
     * @return list<Limit>
     */
    public static function limits(Request $request): array
    {
        return [
            Limit::perMinute(self::ATTEMPTS_PER_EMAIL_AND_IP)->by(self::emailAndIpKey($request)),
            Limit::perMinute(self::ATTEMPTS_PER_IP)->by('ip:'.$request->ip()),
        ];
    }

    public function clearEmailAndIpLimit(Request $request): void
    {
        // ThrottleRequests stores each named limit under md5(limiter name . limit key).
        $this->limiter->clear(md5(self::NAME.self::emailAndIpKey($request)));
    }

    private static function emailAndIpKey(Request $request): string
    {
        $email = $request->input('email');
        $email = is_string($email) ? Str::lower(trim($email)) : '';

        return 'email:'.$email.'|ip:'.$request->ip();
    }
}
