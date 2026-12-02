<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

/**
 * Messages name the setting only, never its value.
 *
 * An https APP_URL does not enforce HTTPS connections; redirection, HSTS and
 * trusted proxies are deployment concerns (ADR 0005).
 */
final class ProductionConfigurationGuard
{
    /**
     * @throws UnsafeProductionConfigurationException
     */
    public static function assertSafe(
        string $environment,
        mixed $debug,
        mixed $secureCookie,
        mixed $httpOnlyCookie,
        mixed $url,
    ): void {
        if ($environment !== 'production') {
            return;
        }

        $violations = [];

        if ($debug !== false) {
            $violations[] = 'debug mode must be disabled (APP_DEBUG=false)';
        }

        if ($secureCookie !== true) {
            $violations[] = 'the session cookie must be Secure (SESSION_SECURE_COOKIE=true)';
        }

        if ($httpOnlyCookie !== true) {
            $violations[] = 'the session cookie must be HttpOnly (SESSION_HTTP_ONLY=true)';
        }

        if (! is_string($url) || ! str_starts_with(strtolower($url), 'https://')) {
            $violations[] = 'the application URL must use https (APP_URL)';
        }

        if ($violations !== []) {
            throw new UnsafeProductionConfigurationException(
                'Refusing to boot in production: '.implode('; ', $violations).'.'
            );
        }
    }
}
